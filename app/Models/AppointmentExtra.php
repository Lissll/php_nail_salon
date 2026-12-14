<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class AppointmentExtra extends Model 
{
     use SoftDeletes; 
     
     protected $fillable=['name','description','price','duration']; 
     protected $casts=['price'=>'decimal:2','duration'=>'integer']; 
}