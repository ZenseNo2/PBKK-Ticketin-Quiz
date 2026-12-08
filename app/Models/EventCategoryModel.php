<?php

namespace App\Models;

use CodeIgniter\Model;

class EventCategoryModel extends Model
{
    protected $table          = 'event_categories';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $allowedFields  = ['category_name', 'description', 'icon', 'color'];
    protected $useTimestamps  = true;
    protected $useSoftDeletes = true;
}
