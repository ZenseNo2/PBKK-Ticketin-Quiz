<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentLogModel extends Model
{
    protected $table          = 'payment_logs';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $allowedFields  = ['payment_id', 'gateway_event_id', 'payload', 'signature_valid', 'result', 'processed_at'];
}
