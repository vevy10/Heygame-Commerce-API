<p>Bonjour,</p>

<p>Voici le rapport quotidien des commandes pour le <strong>{{ \Illuminate\Support\Carbon::parse($reportDate)->format('d/m/Y') }}</strong>.</p>

<ul>
    <li>Nombre de commandes : {{ $totals['orders'] }}</li>
    <li>Total HT : {{ number_format($totals['total_without_vat'], 2, ',', ' ') }} €</li>
    <li>Total TTC : {{ number_format($totals['total_with_vat'], 2, ',', ' ') }} €</li>
</ul>

<p>Vous trouverez la liste complète des commandes dans le fichier CSV joint.</p>

<p>Cordialement,<br/>L’équipe HeyGame</p>
