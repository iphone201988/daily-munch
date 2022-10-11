<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;


class Post extends Model
{
    use  HasFactory, Notifiable;
    protected $fillable = [
        'title',
        'description',
        'feeling_before',
        'feeling_after',
        'privacy_type',
        'is_active',
    ];


    public function getPostMedia()
    {
        return $this->hasMany(Post_media::class, 'post_id', 'id');
    }

    // public function before_post(){
    //   return $this->belongsTo(Feeling::class , 'feeling_before','id');
    // }

    // public function after_post(){
    //     return $this->belongsTo(Feeling::class , 'feeling_after','id'); 
    // }

    public function before_post()
    {
        return $this->hasOne(Feeling::class, 'id', 'feeling_before');
    }

    public function after_post()
    {
        return $this->hasOne(Feeling::class, 'id', 'feeling_after');
    }

    public function post_user(){
        return $this->hasOne(User::class ,'id','user_id');
      }
}
