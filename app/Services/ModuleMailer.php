<?php
namespace App\Services;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
class ModuleMailer
{
 public static function send($recipients,$mail,string $module): bool{
  try{Mail::to($recipients)->queue($mail);return true;}
  catch(\Symfony\Component\Mailer\Exception\TransportExceptionInterface $e){
   Log::warning('Module notification transport failed.',['module'=>$module,'transport_code'=>$e->getCode()]);
   Session::flash($module==='auditmanagement'?'audit_notification_warning':($module==='objectives'?'objective_mail_warning':'risk_notification_warning'),'Your record was saved, but notification emails could not be delivered. Do not submit it again.');
   return false;
  }
 }

    public static function reminderRecipients(array ...$groups): array
    {
        $recipients = [];
        foreach (array_merge(...$groups) as $address) {
            $email = trim((string) $address);
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) $recipients[strtolower($email)] = $email;
        }
        return array_values($recipients);
    }

    public static function sendAfterSave($recipients, $mail, string $module, ?int $recordId = null): void
    {
        try {
            Mail::to($recipients)->send($mail);
        } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $exception) {
            Log::warning('Record notification transport failed.', [
                'module' => $module,
                'record_id' => $recordId,
                'notification' => get_class($mail),
                'transport_code' => $exception->getCode(),
            ]);
            Session::flash('record_notification_warning',
                'One or more notification emails could not be sent. Check the record status before retrying.');
        }
    }
}
