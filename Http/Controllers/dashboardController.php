<?php

namespace App\Http\Controllers;

use DB;
use Illuminate\Http\Request;
use App\Models\AddStudent;
use App\Models\Fee;
use App\Models\Refund;
use App\Models\Visitor;

class dashboardController extends Controller
{
    public function show()
    {
        $yearlyCounts = AddStudent::selectRaw('YEAR(created_at) as year, COUNT(*) as total')

            ->groupBy('year')
            ->orderBy('year', 'desc')
            ->get();
        $totalStudents = AddStudent::get()->count();

        $yearly_paid_students = AddStudent::selectRaw('YEAR(created_at) as year, COUNT(*) as total')

            ->where('remaining_fee', '>', 0)
            ->groupBy('year')
            ->orderBy('year', 'desc')
            ->get();

        $yearly_paid_fee = AddStudent::selectRaw('YEAR(created_at) as year,
                                                                COUNT(*) as total_students,
                                                                SUM(totalfee) as total_fee,
                                                                SUM(remaining_fee) as total_remaining_fee,
                                                                SUM(totalfee - remaining_fee) as total_paid_fee
                                                            ')
            ->groupBy('year')
            ->orderBy('year', 'desc')
            ->get();


        $yearly_refunded_amount = Refund::selectRaw('
            YEAR(created_at) as year, 
            COUNT(*) as total_students,          
            SUM(paid_amount) as total_refunded_fee
        ')
            ->groupBy('year')
            ->orderBy('year', 'desc')
            ->get();







        $yearly_remaining_fee = AddStudent::selectRaw('
        COUNT(*) as total_students,
                YEAR(created_at) as year,
                SUM(remaining_fee) as total_remaining_fee
            ')
            ->groupBy('year')
            ->orderBy('year', 'desc')
            ->get();

        $yearly_visitors = Visitor::selectRaw('YEAR(created_at) as year, COUNT(*) as total_visitors')
            ->groupBy('year')
            ->orderBy('year', 'desc')
            ->get();



        $students = AddStudent::latest()->paginate(3);
        return view('home', compact('yearlyCounts', 'totalStudents', 'yearly_paid_students', 'yearly_paid_fee', 'yearly_remaining_fee', 'students', 'yearly_refunded_amount','yearly_visitors'));
    }

}
