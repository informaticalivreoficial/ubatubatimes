<?php

namespace App\Models;

use App\Support\Cropper;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

class Post extends Model
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $table = 'posts'; 

    protected $fillable = [ 
        'autor',
        'type',
        'title',
        'content',
        'slug',
        'tags',
        'views',
        'readingTime',
        'metaDescription',
        'excerpt',
        'category',
        'comments',
        'highlight',
        'cat_pai',        
        'status',
        'menu',
        'thumb_caption',
        'publish_at'
    ];

    protected $casts = [
        'status' => 'boolean',
        'comments' => 'boolean',
        'instagram_posted_at' => 'datetime',
    ];
    
    protected static function boot()
    {
        parent::boot();        
    }

    protected static function booted()
    {
        static::saving(function ($post) {
            $post->setSlug();

            $content = html_entity_decode(strip_tags($post->content));

            $words = str_word_count(
                mb_strtolower($content),
                0,
                'àáâãäåçèéêëìíîïñòóôõöùúûüýÿ'
            );

            $post->readingTime = max(1, ceil($words / 200));
        });

        static::deleting(function ($post) {
            // Só deleta as imagens no forceDelete
            if ($post->isForceDeleting()) {
                Storage::disk()->deleteDirectory("posts/{$post->type}/{$post->id}");
                $post->images()->delete();
            }
        });
    }

    /**
     * Scopes
    */
    public function scopePostson($query)
    {
        return $query->where('status', 1);
    }
    
    public function scopePostsoff($query)
    {
        return $query->where('status', 0);
    }

    /**
     * Relacionamentos
    */
    public function user()
    {
        return $this->belongsTo(User::class, 'autor', 'id');
    }
    
    public function category()
    {
        return $this->hasOne(CatPost::class, 'id', 'category');
    }
    
    public function categoryObject()
    {
        return $this->hasOne(CatPost::class, 'id', 'category');
    }
    
    public function userObject()
    {
        return $this->hasOne(User::class, 'id', 'autor');
    }
    
    public function images()
    {
        return $this->hasMany(PostGb::class, 'post', 'id')->orderBy('cover', 'ASC');
    }

    public function countimages()
    {
        return $this->hasMany(PostGb::class, 'post', 'id')->count();
    }

    /**
     * Accerssors and Mutators
     */

    public function getContentWebAttribute()
    {
        return Str::words($this->content, '20', ' ...');
    }

    public function cover()
    {
        $cover = $this->coverImage();

        if (!$cover || empty($cover->path)) {
            return asset('theme/images/image.jpg');
        }

        return Cropper::thumb($cover['path'], 720, 480);
    }    

    /**
     * URL da capa sem gerar thumbnail e sem checar o disco: usada em páginas
     * que só precisam exibir a imagem já enviada (ex.: mídia kit).
     */
    public function coverUrl()
    {
        $cover = $this->coverImage();

        if (!$cover || empty($cover->path)) {
            return asset('theme/images/image.jpg');
        }

        return Storage::url($cover->path);
    }

    /**
     * Imagem de capa (flag cover=1) ou, na falta dela, a primeira imagem.
     */
    protected function coverImage(): ?PostGb
    {
        // Reaproveita a relação já carregada (evita N+1 no feed e listagens).
        $images = $this->relationLoaded('images')
            ? $this->getRelation('images')
            : $this->images()->get();

        return $images->where('cover', 1)->first() ?? $images->first();
    }

    public function nocover()
    {
        // Reaproveita a relação já carregada e não gera thumbnail.
        $cover = $this->coverImage();

        if (!$cover || !Storage::disk()->exists($cover->path)) {
            return asset('theme/images/image.jpg');
        }

        return Storage::url($cover->path);
    }  

    public function setPublishAtAttribute($value)
    {
        if (!$value) {
            $this->attributes['publish_at'] = null;
            return;
        }

        // Se já é Carbon ou datetime, formata direto
        if ($value instanceof \Carbon\Carbon || $value instanceof \DateTime) {
            $this->attributes['publish_at'] = $value->format('Y-m-d');
            return;
        }

        // Se é string no formato d/m/Y (vindo do front)
        $this->attributes['publish_at'] = \Carbon\Carbon::createFromFormat('d/m/Y', $value)->format('Y-m-d');
    }

    public function getPublishAtAttribute($value)
    {
        return $value 
            ? Carbon::parse($value)->format('d/m/Y') 
            : null;
    }
 
    
    public function setSlug()
    {
        if (!empty($this->title)) {
    
            $baseSlug = Str::slug($this->title);
            $slug = $baseSlug;
            $count = 1;
    
            while (
                Post::where('slug', $slug)
                    ->where('id', '!=', $this->id)
                    ->exists()
            ) {
                $slug = $baseSlug . '-' . str_pad($count, 2, '0', STR_PAD_LEFT);
                $count++;
            }
    
            $this->attributes['slug'] = $slug;
        }
    }   
    
}
