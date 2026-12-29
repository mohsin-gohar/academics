<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassMembership extends Model
{
    protected $fillable = ['school_id','student_id','class_id','section_id','joined_on','left_on','current_slot'];
    protected $casts = ['joined_on'=>'date','left_on'=>'date'];
    public function student() { return $this->belongsTo(Student::class); }
    public function classModel() { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function section() { return $this->belongsTo(Section::class); }
    public function scopeCurrent($query) { return $query->where('current_slot', 1); }
}
