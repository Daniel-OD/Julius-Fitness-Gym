@php
    $confirm = fn (string $text): string => '<mark class="rounded bg-amber-200 px-1 text-zinc-900">[de confirmat: '.e($text).']</mark>';
@endphp

<x-layouts.minimal title="Politica de confidențialitate">
    <article lang="ro" class="space-y-4 text-sm leading-relaxed text-zinc-700 dark:text-zinc-300 [&_h1]:text-2xl [&_h1]:font-bold [&_h2]:pt-3 [&_h2]:text-lg [&_h2]:font-semibold [&_li]:ml-5 [&_li]:list-disc [&_a]:underline">
        <h1>Politica de confidențialitate</h1>
        <p><strong>Proiect de text</strong>, în curs de verificare. Ultima actualizare: 30.12.2026.</p>

        <h2>Cine suntem</h2>
        <p>FITGYM DIAMANU S.R.L., CUI 35587227, nr. în registrul comerțului J2016000080315, cu sediul în Str. Wesselényi Miklós 2, Jibou, administrează Julius Fitness Gym (Str. Tudor Vladimirescu 2, Jibou) și este operatorul datelor tale.</p>
        <p>Pentru orice cerere despre date ne poți scrie la <a href="mailto:contact@juliusgym.ro">contact@juliusgym.ro</a> {!! $confirm('testarea adresei') !!}, poți cere la recepție sau ne poți trimite o scrisoare la sediu.</p>

        <h2>Ce date prelucrăm, de ce și în ce temei</h2>
        <ul>
            <li>Nume, email, telefon, parolă (păstrată criptat): contul tău și legătura cu tine (contract).</li>
            <li>Data nașterii, gen, adresă, fotografie: evidența membrilor și identificarea la recepție (contract și interesul nostru de a preveni folosirea abonamentului de către altcineva).</li>
            <li>Obiectiv și de unde ai aflat de noi: îmbunătățirea serviciilor (interes legitim).</li>
            <li>Abonamente, facturi și plăți: administrarea abonamentului și contabilitate (contract și obligație legală).</li>
            <li>Intrările și ieșirile din sală, cu ora: verificarea accesului (contract și interesul nostru de a controla accesul).</li>
            <li>Contact de urgență: anunțarea unei persoane în caz de nevoie (interes legitim). Te rugăm să anunți persoana respectivă.</li>
            <li>Datele din cererile de informații: ca să îți răspundem (demersuri înainte de contract).</li>
        </ul>
        <p>Datele vin de la tine sau sunt completate de personal la recepție. Fără nume și date de contact nu îți putem face cont sau abonament; celelalte sunt opționale.</p>

        <h2>Supraveghere video</h2>
        <p>Sala are camere video, pentru siguranța persoanelor și a bunurilor (interes legitim). Camerele sunt în {!! $confirm('ce zone') !!} și nu filmează în vestiare sau toalete {!! $confirm('nicio cameră în aceste spații') !!}. Imaginile se păstrează {!! $confirm('câte zile') !!} și le poate vedea {!! $confirm('cine') !!}. Autoritățile le primesc când legea o cere.</p>

        <h2>Cine primește datele</h2>
        <p>Personalul sălii, în limita atribuțiilor. Furnizorii care ne ajută: găzduirea serverului, trimiterea emailurilor, serviciile de contabilitate și întreținerea aplicației. Autoritățile primesc date când legea o cere. Paginile publice încarcă fonturi de la Google, care primește astfel adresa IP a vizitatorului. Unii furnizori pot prelucra date în afara Spațiului Economic European, caz în care se aplică garanțiile cerute de lege (decizie de adecvare sau clauze contractuale standard). Nu vindem datele.</p>

        <h2>Cât le păstrăm</h2>
        <ul>
            <li>Cont și profil: cât ești membru și cel mult 5 ani după încheierea ultimului abonament.</li>
            <li>Facturi și documente contabile: 5 ani, socotiți de la 1 iulie a anului următor, conform legii contabilității.</li>
            <li>Intrările și ieșirile din sală: un an.</li>
            <li>Cererile de informații: cel mult 5 ani.</li>
            <li>Copiile de siguranță: cel mult 5 ani.</li>
        </ul>

        <h2>Cum le protejăm</h2>
        <p>Conexiunea cu site-ul este criptată, parolele nu se păstrează în clar, fotografiile nu sunt publice, iar personalul are acces doar cât îi cere rolul. Nu facem profilare și nu luăm decizii cu efect juridic exclusiv automat.</p>

        <h2>Drepturile tale</h2>
        <p>Ai dreptul de acces, rectificare, ștergere, restricționare, portabilitate și opoziție. Unde prelucrarea se bazează pe acordul tău, îl poți retrage oricând. Dacă ai cont, din pagina <a href="{{ route('member.data') }}">Datele mele</a> poți descărca o copie a datelor și poți cere ștergerea lor. La ștergere, facturile și numele de pe ele se păstrează cât cere legea. Îți răspundem în cel mult o lună.</p>
        <p>Poți depune plângere la Autoritatea Națională de Supraveghere a Prelucrării Datelor cu Caracter Personal (<a href="https://www.dataprotection.ro" rel="noopener" target="_blank">dataprotection.ro</a>).</p>

        <h2>Cookie-uri</h2>
        <p>Folosim cookie-uri necesare funcționării site-ului (sesiunea, protecția formularelor, „ține-mă minte”). Nu folosim cookie-uri de publicitate sau de analiză.</p>

        <h2>Modificări</h2>
        <p>Dacă schimbăm politica, publicăm noua variantă pe această pagină, cu data actualizării.</p>
    </article>
</x-layouts.minimal>
