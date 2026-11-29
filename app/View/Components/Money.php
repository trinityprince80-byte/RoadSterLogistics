<?php
namespace App\View\Components;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use App\Support\Money as MoneyHelper;
class Money extends Component
{
    public function __construct(public float|int|string $amount = 0){}
    public function render(): View|Closure|string { return view('components.money'); }
}
