<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Log;

class webmanageController extends Controller
{


        
        public function getMessages()
        {
            
        
            $response = Http::withHeaders([
                'X-API-KEY' => 'Resource@123',
                'Accept' => 'application/json',
            ])->get('https://www.resourceeduhub.com/api/message');
        
            if ($response->successful()) {
                $messages = $response->json();
                $unsorted = $messages['data'] ?? $messages;
                $sorted = collect($unsorted)->sortByDesc('id')->values()->all();
                $count = count($unsorted);
        
                return response()->json([
                    'success' => true,
                    'messages' => $sorted,
                    'count' => $count
                ]);
            }
        
            return response()->json([
                'success' => false,
                'error' => $response->body()
            ], $response->status());
        }








    public function getApplications()
    {

        $response = Http::withHeaders([
           'X-API-KEY' => 'Resource@123',
            'Accept' => 'application/json',
        ])->get('https://www.resourceeduhub.com/api/apply');

        if ($response->successful()) {
            $applications = $response->json();
            $data = $applications['data'] ?? $applications;
            $sorted = collect($data)->sortByDesc('id')->values()->all();

            return response()->json([
                'success' => true,
                'applications' => $sorted,
                'count' => count($sorted)
            ]);
        }

        return response()->json(['success' => false], $response->status());
    }



    public function getAppointments()
    {
        

        $response = Http::withHeaders([
            'X-API-KEY' => 'Resource@123',
            'Accept' => 'application/json',
        ])->get('https://www.resourceeduhub.com/api/appointment');

        if ($response->successful()) {
            $appointments = $response->json();
            $data = $appointments['data'] ?? $appointments;
            $sorted = collect($data)->sortByDesc('id')->values()->all();

            return response()->json([
                'success' => true,
                'appointments' => $sorted,
                'count' => count($sorted)
            ]);
        }

        return response()->json(['success' => false], $response->status());
    }

    public function getUnseenMessageCount()
    {

        $headers = [
            'X-API-KEY' => 'Resource@123',
            'Accept' => 'application/json',
        ];

        $messageRes = Http::withHeaders($headers)->get('https://www.resourceeduhub.com/api/message');
        $appointmentRes = Http::withHeaders($headers)->get('https://www.resourceeduhub.com/api/appointment');
        $applicationRes = Http::withHeaders($headers)->get('https://www.resourceeduhub.com/api/apply');

        $messageCount = 0;
        $appointmentCount = 0;
        $applicationCount = 0;

        if ($messageRes->successful()) {
            $messages = $messageRes->json();
            $messageData = $messages['data'] ?? $messages;
            $messageCount = collect($messageData)->where('seen', 0)->count();
        }

        if ($appointmentRes->successful()) {
            $appointments = $appointmentRes->json();
            $appointmentData = $appointments['data'] ?? $appointments;
            $appointmentCount = collect($appointmentData)->where('seen', 0)->count();
        }

        if ($applicationRes->successful()) {
            $applications = $applicationRes->json();
            $applicationData = $applications['data'] ?? $applications;
            $applicationCount = collect($applicationData)->where('seen', 0)->count();
        }

        $totalUnseen = $messageCount + $appointmentCount + $applicationCount;

        return response()->json([
            'success' => true,
            'count' => $totalUnseen,
            'details' => [
                'messages' => $messageCount,
                'appointments' => $appointmentCount,
                'applications' => $applicationCount
            ]
        ]);
    }



public function hello()
{
    $response = Http::withHeaders([
        'X-API-KEY' => 'Resource@123',
    ])->get('https://www.resourceeduhub.com/api/message');

    dd($response->body()); 
}








}
