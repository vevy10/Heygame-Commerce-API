<p>Bonjour {{ $order->user->name }},</p>

<p>Le statut de votre commande <strong>#{{ $order->id }}</strong> a été mis à jour.</p>

<ul>
    <li>Statut : {{ ucfirst($order->status) }}</li>
    <li>Total HT : {{ number_format($order->total_without_vat, 2, ',', ' ') }} €</li>
    <li>Total TTC : {{ number_format($order->total_with_vat, 2, ',', ' ') }} €</li>
</ul>

<p>Produits concernés :</p>
<ul>
    @foreach($order->items as $item)
        <li>
            {{ $item->product->name }} — quantité : {{ $item->quantity }}
            ({{ number_format($item->price_with_vat, 2, ',', ' ') }} € TTC / unité)
        </li>
    @endforeach
</ul>

<p>Merci pour votre confiance,<br/>L’équipe HeyGame</p>
