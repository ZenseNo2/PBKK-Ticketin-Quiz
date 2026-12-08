<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table          = 'events';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $allowedFields  = ['organizer_id', 'category_id', 'event_name', 'slug', 'description', 'poster', 'event_date', 'start_time', 'end_time', 'venue', 'address', 'status'];
    protected $useTimestamps  = true;
    protected $useSoftDeletes = true;

    /** Event + kategori + organizer + ringkasan harga dan stok tiket aktif. */
    public function withSummary(): self
    {
        $this->select('events.*, c.category_name, c.icon AS category_icon, c.color AS category_color, u.name AS organizer_name, COALESCE(t.min_price, 0) AS min_price, COALESCE(t.quota, 0) AS quota, COALESCE(t.sold, 0) AS sold, COALESCE(t.reserved, 0) AS reserved, COALESCE(t.types, 0) AS ticket_types', false)
            ->join('event_categories c', 'c.id = events.category_id')
            ->join('users u', 'u.id = events.organizer_id')
            ->join("(SELECT event_id, MIN(price) AS min_price, SUM(quota) AS quota, SUM(sold_qty) AS sold, SUM(reserved_qty) AS reserved, COUNT(*) AS types FROM ticket_categories WHERE deleted_at IS NULL AND status = 'active' GROUP BY event_id) t", 't.event_id = events.id', 'left', false);

        return $this;
    }

    /** Batasi ke event yang boleh diakses pengguna (admin: semua). */
    public function managedBy(array $user): self
    {
        match ($user['role_name']) {
            'admin'     => null,
            'organizer' => $this->where('events.organizer_id', (int) $user['id']),
            'officer'   => $this->where('events.id IN (SELECT event_id FROM event_officers WHERE officer_id = ' . (int) $user['id'] . ')', null, false),
            default     => $this->where('1 = 0', null, false),
        };

        return $this;
    }

    public function uniqueSlug(string $name): string
    {
        helper(['url', 'text']);
        $base = url_title(convert_accented_characters($name), '-', true) ?: 'event';
        $slug = $base;
        for ($i = 2; $this->db->table('events')->where('slug', $slug)->countAllResults() > 0; $i++) {
            $slug = $base . '-' . $i;
        }

        return $slug;
    }
}
