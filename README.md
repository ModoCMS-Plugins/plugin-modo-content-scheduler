# Modo Content Scheduler

[English version](README.en.md)

**Bloki treści z harmonogramem dla Modo CMS 3.x**: pokazuj promocje, komunikaty
i sekcje sezonowe tylko w wybranym okresie. Bez CDN, bez zewnętrznych usług.

Repozytorium: [ModoCMS-Plugins/plugin-modo-content-scheduler](https://github.com/ModoCMS-Plugins/plugin-modo-content-scheduler)

☕ Wsparcie: [ko-fi.com/multicolorplugins](https://ko-fi.com/multicolorplugins)

---

## 1. Instalacja

1. Pobierz repozytorium (**Code → Download ZIP**) albo sklonuj je.
2. Skopiuj **zawartość** do `plugins/modo-content-scheduler/`.
3. Włącz **Modo Content Scheduler** w **Wtyczki → Wtyczki**.
4. Otwórz **Wtyczki → Modo Content Scheduler** i dodaj pierwszy blok.
5. Wyczyść cache stron, jeśli jest włączony.

Wymagania: PHP 8.0+, Modo CMS 3.0+.

---

## 2. Shortcode

```text
[modo_schedule id="promo-2026"]
[modo_schedule id="promo-2026" fallback="Oferta wkrótce"]
[modo_schedule from="2026-12-01" to="2026-12-31"]
    <p>Treść świąteczna</p>
[/modo_schedule]
```

- `id` / `key` — klucz bloku z panelu,
- `fallback` — tekst, gdy blok jest nieaktywny,
- `from` / `to` — zakres dat dla treści inline (format `RRRR-MM-DD` lub data i godzina).

Funkcje motywu:

```php
<?php echo modo_schedule('promo-2026'); ?>
<?php if (modo_schedule_active('promo-2026')): ?>…<?php endif; ?>
```

---

## 3. Panel

- lista bloków z informacją, czy są aktywne teraz,
- edycja klucza, tytułu, treści HTML, daty start/koniec i statusu,
- usuwanie,
- przycisk **Wyczyść cache**.

---

## 4. Cache

Zapis i usunięcie bloku czyszczą cache stron. Przejście w czasie start/koniec
może być opóźnione o TTL cache — użyj **Wyczyść cache** lub krótkiego TTL
w okresie kampanii.

---

## 5. Dane

```text
modo_schedule_blocks
```

Dezaktywacja niczego nie usuwa.

---

## 6. Bezpieczeństwo

- CSRF w panelu,
- prepared statements,
- escaping pól formularza,
- treść HTML jest dozwolona dla zaufanych redaktorów (jak w edytorze stron).

---

## 7. Inspiracja

- **DisplayOnDate** — **risingisland**, [repo](https://github.com/GetSimpleCMS-CE-plugins/plugin-DisplayOnDate). Inspiracja funkcjonalna; implementacja dla Modo CMS została napisana od zera i nie kopiuje kodu oryginału.

---

## 8. Licencja

MIT — szczegóły w pliku [LICENSE](LICENSE).
