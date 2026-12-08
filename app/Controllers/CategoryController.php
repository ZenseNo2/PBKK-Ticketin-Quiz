<?php

namespace App\Controllers;

class CategoryController extends BaseController
{
    public const ICONS  = ['mortarboard', 'music-note-beamed', 'book', 'stars', 'people', 'calendar-event', 'palette', 'trophy', 'controller', 'heart'];
    public const COLORS = ['blue', 'purple', 'green', 'orange', 'pink', 'indigo', 'teal', 'red'];

    public function index(): string
    {
        return view('admin/categories/index', [
            'title'      => 'Kategori Acara',
            'categories' => db_connect()->table('event_categories c')->select('c.*, COUNT(e.id) AS total', false)
                ->join('events e', 'e.category_id = c.id AND e.deleted_at IS NULL', 'left')->where('c.deleted_at', null)->groupBy('c.id')->get()->getResultArray(),
        ]);
    }

    public function new(): string
    {
        return view('admin/categories/form', ['title' => 'Kategori Baru', 'category' => null]);
    }

    public function edit(int $id): string
    {
        return view('admin/categories/form', ['title' => 'Ubah Kategori', 'category' => model('EventCategoryModel')->find($id) ?? $this->notFound()]);
    }

    public function create()
    {
        return $this->save(null);
    }

    public function update(int $id)
    {
        return $this->save(model('EventCategoryModel')->find($id) ?? $this->notFound());
    }

    public function delete(int $id)
    {
        $c = model('EventCategoryModel')->find($id) ?? $this->notFound();
        if (model('EventModel')->where('category_id', $id)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Kategori masih dipakai oleh acara.');
        }
        model('EventCategoryModel')->delete($id);
        $this->audit('category.delete', $c['category_name']);

        return redirect()->to('admin/categories')->with('success', 'Kategori dihapus.');
    }

    private function save(?array $category)
    {
        if (! $this->validate([
            'category_name' => ['label' => 'Nama', 'rules' => 'required|max_length[80]'],
            'description'   => ['label' => 'Deskripsi', 'rules' => 'permit_empty|max_length[255]'],
            'icon'          => ['label' => 'Ikon', 'rules' => 'required|in_list[' . implode(',', self::ICONS) . ']'],
            'color'         => ['label' => 'Warna', 'rules' => 'required|in_list[' . implode(',', self::COLORS) . ']'],
        ])) {
            return $this->backWithErrors();
        }
        $d = $this->request->getPost(['category_name', 'description', 'icon', 'color']);
        $category ? model('EventCategoryModel')->update($category['id'], $d) : model('EventCategoryModel')->insert($d);
        $this->audit($category ? 'category.update' : 'category.create', $d['category_name']);

        return redirect()->to('admin/categories')->with('success', 'Kategori disimpan.');
    }
}
