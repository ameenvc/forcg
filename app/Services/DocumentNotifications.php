<?php
namespace App\Services;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Delivery failures must not interrupt a document's recorded workflow decision. */
class DocumentNotifications
{
    public function send($recipients, Mailable $message): bool
    {
        $request=request();
        if(config('module_workflow.queued_document_notifications')){
            try{
                // The database queue shares the business connection: an enclosing
                // transaction rolls its queued notification back with the decision.
                \App\Jobs\SendDocumentNotification::dispatch($recipients,$message)->onConnection('module_notifications')->onQueue('notifications');
                return true;
            }catch(\Throwable $error){
                session()->flash('document_notification_warning','Email could not be queued. Check the document status before retrying, and ask an administrator to check notification delivery.');
                Log::warning('Document notification enqueue failed',['notification'=>get_class($message),'exception'=>get_class($error)]);
                return false;
            }
        }
        if($request->attributes->get('document_mail_unavailable'))return false;
        try {
            Mail::to($recipients)->send($message);
            return true;
        } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $error) {
            // Stop repeat connection attempts during this request only. A later request
            // tries again, so correcting SMTP settings does not require a cache reset.
            $request->attributes->set('document_mail_unavailable',true);
            session()->flash('document_notification_warning','An email notification could not be sent. Check the document status in the register before retrying, and ask an administrator to check outgoing mail.');
            Log::warning('Document email delivery failed',[
                'notification'=>get_class($message),
                'route'=>$request->route()?$request->route()->getName():null,
                'exception'=>get_class($error),
            ]);
            return false;
        }
    }
}
