<?php
namespace App\Notifications;

use App\Channels\SmsMessage;
use App\Models\EmailSMSTemplate;
use App\Utilities\Overrider;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoanPaymentNotification extends Notification {
    use Queueable;

    private $transaction;
    private $template;
    private $replace = [];

    public function __construct($data) {
        Overrider::load("Settings");
        $this->template = EmailSMSTemplate::where('slug', 'LOAN_PAYMENT')->first();
        
        $loanBalance = ($data['loan']->total_payable ?? 0) - ($data['loan']->total_paid ?? 0);
        
        $this->replace['name'] = $data['loan']->borrower->name;
        $this->replace['amount'] = decimalPlace($data['amount'], currency($data['loan']->currency->name));
        $this->replace['loanBalance'] = decimalPlace($loanBalance, currency($data['loan']->currency->name));
        $this->replace['dateTime'] = $data['paid_at'];
    }

    public function via($notifiable) {
        $channels = [];
        if ($this->template != null) {
            if ($this->template->email_status == 1) {
                $channels[] = 'mail';
            }
            if ($this->template->sms_status == 1) {
                $channels[] = \App\Channels\SMS::class;
            }
            if ($this->template->notification_status == 1) {
                $channels[] = 'database';
            }
        }
        return $channels;
    }

    public function toMail($notifiable) {
        $message = processShortCode($this->template->email_body, $this->replace);
        return (new MailMessage)
            ->subject($this->template->subject)
            ->markdown('email.notification', ['message' => $message]);
    }

    public function toSMS($notifiable) {
        $message = processShortCode($this->template->sms_body, $this->replace);
        return (new SmsMessage())
            ->setContent($message)
            ->setRecipient($notifiable->country_code . $notifiable->mobile);
    }

    public function toArray($notifiable) {
        $message = processShortCode($this->template->notification_body, $this->replace);
        return ['message' => $message];
    }
}