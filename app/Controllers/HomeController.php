<?php

namespace App\Controllers;

class HomeController extends BaseController
{
    public function index(): string
    {
        $base = static fn () => model('EventModel', false)->withSummary()
            ->where('events.status', 'published')->where('events.event_date >=', date('Y-m-d'));

        return view('public/home', [
            'title'      => 'Beranda',
            'popular'    => $base()->orderBy('sold', 'DESC')->findAll(6),
            'latest'     => $base()->orderBy('events.id', 'DESC')->findAll(8),
            'categories' => model('EventCategoryModel')->orderBy('id')->findAll(),
        ]);
    }
}
