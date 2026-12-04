<?php

namespace App\Console\Commands;

use App\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class AdminPasswordCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:password {password?} {--siged-once}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Updates admin\'s user password';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        if ($this->option('siged-once')) {
            $secret = getenv('SIGED_ADMIN_RESET_PASSWORD');
            if (!is_string($secret) || $secret === '') {
                $this->error('Administrative password secret is missing.');
                return self::FAILURE;
            }
            return DB::transaction(function () use ($secret) {
                DB::table('siged_bootstrap')->where('id',1)->lockForUpdate()->firstOrFail();
                if (DB::table('siged_bootstrap')->where('id',3)->exists()) {
                    return self::SUCCESS;
                }
                $users = User::query()->whereHas('employee',fn ($q)=>$q->where('matricula','admin'))->with('employee','type')->get();
                if ($users->count() !== 1 || !$users->first()->isAdmin() || !$users->first()->isActive()) {
                    $this->error('Expected exactly one active administrator; no account changed.');
                    return self::FAILURE;
                }
                $user=$users->first();
                DB::table('portal.funcionario')->where('ref_cod_pessoa_fj',$user->getKey())->where('matricula','admin')
                    ->update(['senha'=>Hash::make($secret),'data_troca_senha'=>now()]);
                $stored=DB::table('portal.funcionario')->where('ref_cod_pessoa_fj',$user->getKey())->value('senha');
                if (!Hash::check($secret,$stored)) {
                    throw new \RuntimeException('Administrative credential verification failed.');
                }
                Cache::forget('user_'.$user->getKey());
                // Exercise the same credential provider that the login form uses.
                $provider=Auth::guard('web')->getProvider();
                $credentials=['login'=>'admin','password'=>$secret];
                $candidate=$provider->retrieveByCredentials($credentials);
                if (!$candidate || !$provider->validateCredentials($candidate,$credentials)) {
                    throw new \RuntimeException('Administrator authentication provider rejected the configured credential.');
                }
                DB::table('siged_bootstrap')->insert(['id'=>3]);
                $this->info('SIGED administrator credential configured; web authentication provider verified.');
                return self::SUCCESS;
            });
        }
        if (!$this->argument('password')) {
            $this->error('Password required.');
            return self::FAILURE;
        }
        $password = Hash::make($this->argument('password'));

        DB::update('UPDATE portal.funcionario SET senha = ? WHERE matricula = ?', [$password, 'admin']);

        $this->info('Password updated.');
    }
}
