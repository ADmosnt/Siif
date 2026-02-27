<?php

namespace RTR\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Auth;
use RTR\modelos\TPersona;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        'RTR\Model' => 'RTR\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

       Auth::extend('api', function ($app, $name, array $config) {
        return new class ($app['request']) implements \Illuminate\Contracts\Auth\Guard {
            protected $request;
            protected $user;

            public function __construct($request)
            {
                $this->request = $request;
            }

            public function check()
            {
                return $this->user() !== null;
            }

            public function guest()
            {
                return !$this->check();
            }

            public function user()
            {
                if ($this->user) {
                    return $this->user;
                }

                $token = $this->request->header('Authorization'); // Se espera "Bearer <token>"
                
                if ($token) {
                    $token = str_replace('Bearer ', '', $token);
                    $this->user = TPersona::where('remember_token', $token)->first();
                }

                return $this->user;
            }

            public function id()
            {
                return $this->user ? $this->user->id : null;
            }

            public function validate(array $credentials = [])
            {
                $user = TPersona::where('username', $credentials['username'])->first();

                if ($user && Hash::check($credentials['password'], $user->password)) {
                    $this->user = $user;
                    return true;
                }

                return false;
            }

            public function setUser(\Illuminate\Contracts\Auth\Authenticatable $user)
            {
                $this->user = $user;
            }
        };
    });
      
    }
}
