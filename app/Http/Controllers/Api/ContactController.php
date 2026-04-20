<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Notification;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index()
    {
        return response()->json(ContactMessage::latest()->paginate(20));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'    => 'required|string|max:100',
            'email'   => 'required|email|max:150',
            'phone'   => 'nullable|string|max:20',
            'message' => 'required|string|max:2000',
        ]);

        $contact = ContactMessage::create($data);

        Notification::create([
            'type'    => 'info',
            'title'   => 'رسالة تواصل جديدة',
            'message' => "رسالة من {$contact->name} ({$contact->email})",
            'data'    => ['contact_id' => $contact->id],
        ]);

        return response()->json(['message' => 'تم إرسال رسالتك بنجاح'], 201);
    }

    public function destroy(ContactMessage $contactMessage)
    {
        $contactMessage->delete();
        return response()->json(['message' => 'تم الحذف']);
    }
}
