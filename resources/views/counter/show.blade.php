@extends('layouts.app')
@section('title', 'Counter')
@section('content')
    @if (session('status'))<p class="notice">{{ session('status') }}</p>@endif
    @error('sale')<p class="notice notice--error">{{ $message }}</p>@enderror

    <form method="POST" action="{{ route('counter.start') }}" class="search">
        @csrf
        <input type="text" name="code" placeholder="Scan badge or type student ID" aria-label="Scan badge" autocomplete="off" @if (! $lastSale) autofocus @endif>
        <button type="submit" class="btn">Find</button>
    </form>

    @if (! $active)
        <x-student-search :action="route('counter.home')" :value="request('q')" placeholder="No sticker? Search by name" />

        @if (request()->filled('q'))
            <div class="panel list">
                @forelse ($results as $r)
                    <form method="POST" action="{{ route('counter.start') }}">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $r->id }}">
                        <button type="submit" class="list__row list__row--button">
                            <span><strong>{{ $r->full_name }}</strong> <span class="muted">{{ $r->class_name }}</span></span>
                            <span class="tag">{{ $r->family->code }}</span>
                        </button>
                    </form>
                @empty
                    <p class="muted">No active students match "{{ request('q') }}".</p>
                @endforelse
            </div>
        @endif
    @else
        <div class="counter">
            <section class="panel counter__student">
                <div class="student-card">
                    <span class="avatar avatar--lg" aria-hidden="true">{{ mb_substr($active->first_name, 0, 1) }}{{ mb_substr($active->last_name, 0, 1) }}</span>
                    <div>
                        <h2>{{ $active->full_name }}</h2>
                        <div class="muted">{{ $active->student_code }} · {{ $active->class_name }} · <span class="tag">{{ $active->family->code }}</span></div>
                        <div @class(['balance', 'is-negative' => $active->balance < 0])>@money($active->balance)</div>
                    </div>
                </div>

                @if ($active->allergies)
                    <p class="alert alert--allergy"><strong>Allergy:</strong> {{ $active->allergies }}</p>
                @endif
                @if ($active->food_preference)
                    <p class="alert"><strong>Preference:</strong> {{ $active->food_preference }}</p>
                @endif
                @if ($active->isOnHold())
                    <p class="alert alert--hold"><strong>On hold:</strong> {{ $active->hold_reason }}. No sales until the manager releases it.</p>
                @endif

                @php($siblings = $family->students->reject(fn ($s) => $s->is($active)))
                @if ($siblings->isNotEmpty())
                    <div class="siblings">
                        <span class="muted">{{ $siblings->count() }} {{ Str::plural('sibling', $siblings->count()) }} · tap a name to add</span>
                        @foreach ($siblings as $sib)
                            <form method="POST" action="{{ route('counter.select') }}">
                                @csrf
                                <input type="hidden" name="student_id" value="{{ $sib->id }}">
                                <button type="submit" @class(['chip', 'chip--in' => array_key_exists($sib->id, $cart->items)])>{{ $sib->first_name }}</button>
                            </form>
                        @endforeach
                    </div>
                @endif

                <div class="quick-sale">
                    @foreach ($items as $item)
                        <form method="POST" action="{{ route('counter.add') }}">
                            @csrf
                            <input type="hidden" name="item_id" value="{{ $item->id }}">
                            <button type="submit" class="quick-sale__btn" @disabled($active->isOnHold())>
                                {{ $item->label }}<small>@money($item->price)</small>
                            </button>
                        </form>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('counter.add') }}" class="custom-amount">
                    @csrf
                    <input type="text" name="label" placeholder="Item (optional)" maxlength="40" aria-label="Item">
                    <input type="number" name="amount" min="1" step="1" inputmode="numeric" placeholder="G$" aria-label="Amount" required>
                    <button type="submit" class="btn" @disabled($active->isOnHold())>Add</button>
                </form>
            </section>

            <section class="panel counter__order">
                <h2>Order</h2>
                @if ($students->count() > 1)
                    <p class="muted">Serving {{ $students->pluck('first_name')->implode(', ') }}</p>
                @endif

                @foreach ($students as $s)
                    @php($lines = $cart->items[$s->id] ?? [])
                    <div @class(['order-group', 'is-active' => $s->is($active)])>
                        <div class="order-group__head">
                            <strong>{{ $s->first_name }}</strong>
                            <span>@money($cart->subtotal($s->id))</span>
                        </div>
                        @foreach ($lines as $i => $line)
                            <form method="POST" action="{{ route('counter.remove') }}" class="order-line">
                                @csrf
                                <input type="hidden" name="student_id" value="{{ $s->id }}">
                                <input type="hidden" name="index" value="{{ $i }}">
                                <span>{{ $line['item'] }}</span>
                                <span>@money($line['amount'])</span>
                                <button type="submit" class="link" aria-label="Remove {{ $line['item'] }}">Remove</button>
                            </form>
                        @endforeach
                        @if ($s->balance - $cart->subtotal($s->id) < 0 && $cart->subtotal($s->id) > 0)
                            <p class="warn">{{ $s->first_name }} will go negative: @money($s->balance - $cart->subtotal($s->id))</p>
                        @endif
                    </div>
                @endforeach

                <form method="POST" action="{{ route('counter.confirm') }}">
                    @csrf
                    <button type="submit" class="btn btn--primary btn--block" @disabled($cart->total() === 0)>
                        Confirm @money($cart->total()){{ $cart->childCount() > 1 ? ' for '.$cart->childCount().' children' : '' }}
                    </button>
                </form>
                <form method="POST" action="{{ route('counter.next') }}">
                    @csrf
                    <button type="submit" class="link">Cancel sale</button>
                </form>
            </section>
        </div>
    @endif

    @if ($lastSale)
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="sale-done">
            <div class="modal__box">
                <h2 id="sale-done">Sale complete</h2>
                <table class="table">
                    @foreach ($lastSale['children'] as $c)
                        <tr><td>{{ $c['name'] }}</td><td class="num">@money($c['total'])</td>
                            <td @class(['num', 'is-negative' => $c['balance'] < 0])>New balance @money($c['balance'])</td></tr>
                    @endforeach
                </table>
                <div class="modal__actions">
                    <form method="POST" action="{{ route('counter.same') }}">
                        @csrf
                        <button type="submit" class="btn">{{ count($lastSale['student_ids']) > 1 ? 'Same students' : 'Same student / sibling' }}</button>
                    </form>
                    <form method="POST" action="{{ route('counter.next') }}">
                        @csrf
                        <button type="submit" class="btn btn--primary" autofocus>Next student</button>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection
