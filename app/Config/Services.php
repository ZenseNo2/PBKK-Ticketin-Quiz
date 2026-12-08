<?php

namespace Config;

use App\Services\AccessService;
use App\Services\ActivityService;
use App\Services\BookingService;
use App\Services\MailService;
use App\Services\PaymentService;
use App\Services\QRCodeService;
use App\Services\ReportService;
use App\Services\SettingService;
use App\Services\StatsService;
use App\Services\TicketService;
use CodeIgniter\Config\BaseService;

class Services extends BaseService
{
    public static function settings(bool $getShared = true): SettingService
    {
        return $getShared ? static::getSharedInstance('settings') : new SettingService();
    }

    public static function activity(bool $getShared = true): ActivityService
    {
        return $getShared ? static::getSharedInstance('activity') : new ActivityService();
    }

    public static function access(bool $getShared = true): AccessService
    {
        return $getShared ? static::getSharedInstance('access') : new AccessService();
    }

    public static function booking(bool $getShared = true): BookingService
    {
        return $getShared ? static::getSharedInstance('booking') : new BookingService();
    }

    public static function payment(bool $getShared = true): PaymentService
    {
        return $getShared ? static::getSharedInstance('payment') : new PaymentService();
    }

    public static function tickets(bool $getShared = true): TicketService
    {
        return $getShared ? static::getSharedInstance('tickets') : new TicketService();
    }

    public static function qrcode(bool $getShared = true): QRCodeService
    {
        return $getShared ? static::getSharedInstance('qrcode') : new QRCodeService();
    }

    public static function report(bool $getShared = true): ReportService
    {
        return $getShared ? static::getSharedInstance('report') : new ReportService();
    }

    public static function stats(bool $getShared = true): StatsService
    {
        return $getShared ? static::getSharedInstance('stats') : new StatsService();
    }

    public static function mailer(bool $getShared = true): MailService
    {
        return $getShared ? static::getSharedInstance('mailer') : new MailService();
    }
}
