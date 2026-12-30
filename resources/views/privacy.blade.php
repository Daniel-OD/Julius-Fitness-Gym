@php
    $confirm = fn (string $text): string => '<mark class="rounded bg-amber-200 px-1 text-zinc-900">[de confirmat: '.e($text).']</mark>';
@endphp

<x-layouts.minimal title="Politica de confidențialitate">
    <article lang="ro" class="space-y-4 text-sm leading-relaxed text-zinc-700 dark:text-zinc-300 [&_h1]:text-2xl [&_h1]:font-bold [&_h2]:pt-3 [&_h2]:text-lg [&_h2]:font-semibold [&_li]:ml-5 [&_li]:list-disc [&_a]:underline">
        <h1>Politica de confidențialitate</h1>
        <p><strong>Proiect de text.</strong> Urmează să fie verificat de un avocat. Părțile marcate cu galben trebuie confirmate de sală.</p>

        <h2>Cine suntem</h2>
        <p>FITGYM DIAMANU S.R.L., CUI 35587227, cu sediul în Str. Wesselényi Miklós 2, Jibou, nr. în registrul comerțului {!! $confirm('număr') !!}, administrează Julius Fitness Gym (Str. Tudor Vladimirescu 2, Jibou) și este operatorul datelor tale.</p>
        <p>Pentru orice cerere despre date ne poți scrie la <a href="mailto:contact@juliusgym.ro">contact@juliusgym.ro</a> {!! $confirm('adresa primește mesaje') !!}, poți cere la recepție sau ne poți trimite o scrisoare la sediu.</p>

        <h2>Ce date prelucrăm și de ce</h2>
        <ul>
            <li>Nume, email, telefon, parolă (păstrată criptat): contul tău și legătura cu tine (contract).</li>
            <li>Data nașterii, gen, adresă, fotografie, obiectiv, de unde ai aflat de noi: evidența membrilor și identificarea la recepție (contract și interes legitim).</li>
            <li>Abonamente, facturi și plăți: administrarea abonamentului și contabilitate (contract și obligație legală).</li>
            <li>Intrările și ieșirile din sală, cu ora: verificarea accesului (contract și interes legitim).</li>
            <li>Contact de urgență: anunțarea unei persoane în caz de nevoie (interes legitim). Te rugăm să anunți persoana respectivă.</li>
            <li>Probleme de sănătate, opțional: siguranța antrenamentului, numai cu acordul tău explicit, pe care îl poți retrage oricând {!! $confirm('cum se ia acordul') !!}.</li>
            <li>Datele din cererile de informații: ca să îți răspundem (demersuri înainte de contract).</li>
        </ul>

        <h2>Cine primește datele</h2>
        <p>Personalul sălii, în limita atribuțiilor. Furnizorii care ne ajută: găzduirea serverului {!! $confirm('firma și țara') !!}, trimiterea emailurilor {!! $confirm('furnizorul și țara') !!}, contabilitatea {!! $confirm('firma') !!} și întreținerea aplicației {!! $confirm('cine') !!}. Autoritățile primesc date când legea o cere. Paginile publice încarcă fonturi de la Google, care primește astfel adresa IP a vizitatorului. Nu vindem datele.</p>

        <h2>Cât le păstrăm</h2>
        <ul>
            <li>Cont și profil: pe durata abonamentului și încă {!! $confirm('termen') !!}.</li>
            <li>Facturi și documente contabile: pe durata cerută de legea contabilității {!! $confirm('numărul de ani, cu contabilul') !!}.</li>
            <li>Intrările în sală: {!! $confirm('termen') !!}.</li>
            <li>Cererile de informații fără abonament: {!! $confirm('termen') !!}.</li>
            <li>Copiile de siguranță: {!! $confirm('termen') !!}.</li>
        </ul>

        <h2>Drepturile tale</h2>
        <p>Ai dreptul de acces, rectificare, ștergere, restricționare, portabilitate și opoziție, precum și dreptul de a-ți retrage acordul. Dacă ai cont, din pagina <a href="{{ route('member.data') }}">Datele mele</a> poți descărca o copie a datelor și poți cere ștergerea lor. La ștergere, facturile și numele de pe ele se păstrează cât cere legea. Îți răspundem în cel mult o lună.</p>
        <p>Poți depune plângere la Autoritatea Națională de Supraveghere a Prelucrării Datelor cu Caracter Personal (<a href="https://www.dataprotection.ro" rel="noopener" target="_blank">dataprotection.ro</a>).</p>

        <h2>Cookie-uri</h2>
        <p>Folosim cookie-uri necesare funcționării site-ului (sesiunea, protecția formularelor, „ține-mă minte”). Nu folosim cookie-uri de publicitate sau de analiză.</p>

        <h2>Minori</h2>
        <p>{!! $confirm('vârsta minimă și acordul părintelui') !!}</p>
    </article>
</x-layouts.minimal>
