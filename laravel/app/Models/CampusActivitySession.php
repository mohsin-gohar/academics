<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class CampusActivitySession extends Model
{
    protected $fillable=['school_id','created_by','title','category','resource_label','resource_key','description','starts_at','ends_at','timezone','capacity','status'];
    protected $casts=['starts_at'=>'datetime','ends_at'=>'datetime','capacity'=>'integer'];
    public function bookings(){return $this->hasMany(CampusActivityBooking::class,'session_id');}
    public function localTime(): string {return $this->starts_at->copy()->setTimezone($this->timezone)->format('d M Y H:i T').' – '.$this->ends_at->copy()->setTimezone($this->timezone)->format('d M Y H:i T');}
}
