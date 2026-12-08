<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingItemModel extends Model
{
    protected $table          = 'booking_items';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $allowedFields  = ['booking_id', 'ticket_category_id', 'quantity', 'unit_price', 'subtotal', 'attendees'];
}
