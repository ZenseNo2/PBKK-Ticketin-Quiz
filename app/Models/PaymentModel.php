<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table          = 'payments';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $allowedFields  = ['booking_id', 'payment_reference', 'payment_method', 'pay_code', 'amount', 'payment_status', 'proof_file', 'note', 'verified_by', 'paid_at'];
    protected $useTimestamps  = true;
}
