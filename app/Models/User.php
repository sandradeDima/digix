<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
// use Laravel\Sanctum\HasApiTokens;
use Laravel\Passport\HasApiTokens;
use PhpParser\Node\Expr\FuncCall;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'estado',
        'rol'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];
    public function scopeActive($query){
        return $query->where('estado','activo');
    }
    public function scopeJugador($query){
        return $query->where('rol','jugador');
    }

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
    ];


    //metodos del administrador
    public function configurar_juego(){}
    public function iniciar_juego(){}
    public function pausar_juego(){}


    //metodos del jugador
    public function apostar(){}
    public function pasar(){}
    public function retirarse(){}
    public function mostrar_cartas(){}




    
    public function saldo()
    {
        return $this->hasOne(Saldo::class);
    }

    public function fichas(){
        return $this->HasMany(Ficha::class,'user_id','id');
    }
    public function transacciones(){
        return $this->HasMany(Transaccion::class,'user_id','id');
    }

    public function user_silla(){
        return $this->HasMany(UserSilla::class,'user_id','id');
    }
    public function user_dispositivo(){
        return $this->HasMany(UserDispositivo::class,'user_id','id');
    }

    public static function get_saldo_user($id)
    {        
        $model_ra = self::where('id', $id)
            ->withSum('saldo', 'saldo')
       // ->orderBy('apuestas_en_rondas_max_monto','desc')
        ->first();
        return $model_ra;
        
    }
    public function jugadores_partidas(){
        return $this->hasMany(JugadoresPartida::class ,'user_id','id');
    }

    public function partidas()
    {
        return $this->belongsToMany(Partida::class, 'jugadores_partida', 'jugador_id', 'partida_id')
                    ->withPivot('otro_campo'); // Agrega otros campos si es necesario
    }


  


}
