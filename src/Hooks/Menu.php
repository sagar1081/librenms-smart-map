<?php
namespace LibrenmsSmartMap\Hooks;
use App\Plugins\Hooks\MenuEntryHook;
use Illuminate\Contracts\Auth\Authenticatable;
class Menu extends MenuEntryHook {
 public string $view = 'menu';
 public function authorize(Authenticatable $user, array $settings = []): bool { return $user->can('global-read'); }
 public function data(array $settings = []): array { return []; }
}
