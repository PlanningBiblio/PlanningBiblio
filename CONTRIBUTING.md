# Best practices and glossary

## Entities

### Best practices

* To create a new entity, use `bin/console make:entity`
* When you add a new field, create get and set methods. E.g.: new field `lastname` must be accompanied by `public function getLastname()` and `public function setLastname(string $lastname)`.
* To get an entity field (except in templates), use getXXX(). E.g.: `$agent->getLastname();`
* To set an entity field, use setXXX(). E.g.: `$agent->setLastname("new name");`
* To get an entity field in a template, use the field name without the "get". E.g.: `agent.lastname`
* See https://symfony.com/doc/current/doctrine.html

### Main entities Columns

| name | old name | comment |
| ---- | -------- | ------- |
| aCL | droits |
| active | actif |
| actualAnticipation | anticipation_actuel |
| actualCompTime | recup_actuel |
| actualCredit | solde_actuel |
| actualRemainder | relicat_actuel |
| annualCredit | conges_annuel |
| arrival | arrivee |
| attachmentNA | so |
| attachment1 | pj1 |
| attachment2 | pj2 |
| blocking | bloquant |
| breaktime | breaktime |
| calName | cal_name |
| categories | categories |
| category | categorie |
| change | modification or modif | type int (userId) |
| changeDate | modification | type DateTime |
| comment | texte or commentaires |
| current | actuel |
| day | jour |
| debit | debit |
| delete | supprime | type int (userId) |
| deleteDate | suppr_date |
| deletion | supprime | for Agents, type int, values 0, 1, 2 |
| departure | depart |
| employeeNumber | matricule |
| end | fin |
| entry | saisie_par | type int (userId) |
| entryDate | saisie | type datetime |
| exception | exception |
| floor | etage |
| finished | end | for RecurringAbsence |
| firstname | prenom |
| group | groupe |
| groupId | groupe_id |
| halfDay | halfday | type int |
| halfDayEnd | end_halfday |
| halfDayStart | start_halfday |
| hamacCheck | check_hamac |
| holidayAnticipation | conges_anticipation |
| holidayCompTime | comp_time |
| holidayCredit | conges_credit |
| holidayRemainder | conges_reliquat |
| hours | heures |
| icsCheck | check_ics |
| iCalKey | ical_key |
| iCSCode | code_ics |
| icsUrl | url_ics |
| id | id |
| info | supprime | type int (userId) |
| information | informations |
| key | cle |
| lastLogin | last_login |
| lastModified | last_modified |
| lastname | nom | for Agents |
| line | ligne |
| lock{1,2} | verrou{1,2} |
| login | login |
| lunch | lunch |
| name | nom |
| manager | responsable |
| managersMails | mails_responsables |
| mandatory | obligatoire |
| modelId | model_id |
| msGraphCheck | check_ms_graph |
| number | numero |
| numberOfWeeks | nb_semaine | For WorkingHours |
| password | password |
| order | ordre |
| originId | id_origin or origin_id|
| otherReason | motif_autre |
| position | poste |
| previousAnticipation | anticipation_prec |
| previousCompTime | recup_prec |
| previousCredit | solde_prec |
| previousRemainder | relicat_prec |
| quotaSP | quota_sp |
| weeklyServiceHours | heures_hebdo | For Agent |
| quotaSP | quota_sp | For Position |
| rank | rang |
| recoveryMenu | recup |
| regulationId | regul_id |
| service | service |
| reason | motif |
| refusal | refus | For Holiday |
| replace | remplace |
| requestDate | demande |
| rRule| rrule |
| site | site |
| sites | sites |
| skill | activite |
| skills | activites |
| skills | postes | for Agents |
| start | debut |
| statistics | statistiques |
| status | etat, statut |
| table | tableau |
| teleworking | teleworking |
| user | agent |
| userId | perso_id or agent_id or agentId |
| validLevel1 | valide_n1 |
| validLevel1Date | validation_n1 |
| validLevel2 | valide or valide_n2 |
| validLevel2Date | validation or validation_n2 |
| value | valeur |
| values | valeurs |
| week | semaine |
| weeklyWorkingHours | heures_travail | For Agent |
| workingHours | temps |

## Repositories

| Old | New | Comment |
| ---- | -------- | ------- |
| conges::fetchCredit | Agent::fetchCredits |
| conges::maj | Holiday::insert |
| personnel::delete | Agent::delete |
| personnel::fecth | Agent::get |
| planninghebdo::fetch | WorkingHours::get |

## Migrations

> You should no longer use atomic_update and the maj.php file

* To create a new migration, use `bin/console doctrine:migrations:generate`
    * A new file will be created in src/Migrations/<current_year>/
    * Edit this file :
        * add your migration in the "up" function
        * add the opposite migration in the "down" function
        * add a description in the getDescription function
* To display and execute your migrations :
    * `bin/console doctrine:migrations:list` : show all migration, their status and their description
    * `bin/console doctrine:migrations:execute --up "App\Migrations\Version<migration_number>"` : execute the specified migration
    * `bin/console doctrine:migrations:execute --down "App\Migrations\Version<migration_number>"` : rollback the specified migration
    * `bin/console doctrine:migrations:migrate` : execute all pending migration
    * `bin/console doctrine:migrations:migrate first` : rollback all migrate

> NB: All pending migrations will be automatically executed during Planno updates (when the branch is released). We no longer need to add them to the maj.php file.

## Templates

| Old | New | Comment |
| ---- | -------- | ------- |
| #debut | .start-date| required class by default that enables an invalid message when the date is empty, in an invalid format or the global interval is incorrect |
| #fin | .end-date| **non** required class by default that enables an invalid message when the date is empty, in an invalid format or the global interval is incorrect, to enable required comportment add the `required` attribute to the input (and the `novalidate` attribute to the form to disable default tooltip diplay)|
|  | .one-year | class that restricts the date range selection to 1 year |


## Translation

Translation is now enabled in Planno !!  
It can be used in templates, controllers and even JS files.

The config/packages/translation.yaml file contains all the necessary information to configure the translation.
To change the main language, adjust the default_locale variable.

### Translation files
The translations files are located in the translations directory. Their are named using the following logic : {domain}.{locale}.po

Domains are group into wich translations can be organized. By default, all messages use the default 'messages' domain. Synfony also provides translation files for built-in validation and security messages in the equivalent domains. These files provides roughly 200 translation messages in 57 languages. Feel free to check out the available messages before adding a new one.  

To do so, you can run the following command :
`php bin/console debug:translation {locale}`  
This will list all the available translation messages for a locale, their domain, and their statuses.

The differents statuses :
- empty : the translation message is used somewhere in the code
- unused : the translation message is unused but valid
- missing : the translation message is used in the code but not defined in the translations files of this locale

`--only-unused` or `--only-missing` options can be added to the previous command to display only specific statuses.

The translation files use the following logic for every message :
- `msgid "..."` : the id of the message wich is actually the english version of it
- `msgstr "..." :` the translation in the desired language  

In english translation files, `msgid` and `msgstr` are equal.

```
## Exemple for french translation
msgid "Add"
msgstr "Ajouter"
```

### Fallback
English has been defined as the fallback language when a translation message is not found in the desired locale.  
If the message is missing, the id will be returned.

### Translation inside controllers and php files

```php
// ...
use Symfony\Contracts\Translation\TranslatorInterface;

public function index(TranslatorInterface $translator): Response
{
    $translated = $translator->trans('Symfony is great');
    // ...
}
```

### Translation inside controllers that inherit from BaseController

The **TranslatorInterface** is loaded in the BaseController.\
We can directly use `$this->translator->trans` in Controllers that inherit from BaseController.

To translate a string from the default domain (messages), use `$this->translator->trans` with the string as the first argument.\
E.g.:
```php
$error = $this->translator->trans('This object can\'t be deleted.');
```

To translate a string from an other domain (e.g.:validators), use `$this->translator->trans` with:
1. the string as the first argument
2. an empty array, or an array for replacement, e.g.: `['%status%' => $order->getStatus()],`
3. the domain to use

E.g.:
```php
$error = $this->translator->trans(
  'The CSRF token is invalid. Please try to resubmit the form.',
  [],
  'validators'
  );
$this->addFlash('error', $error);

// (This is what is done in BaseController::csrf_protection)
```



### Translation inside templates and html files

```html
<div class="invalid-feedback">{% trans %}Symfony is great{% endtrans %}</div>
```

### Translation inside JS files

To enable translation inside JS file, a specific translation bundle has been added (BazingaJSTranslationBundle). It implements the Symfony TranslatorInterface and provides the same trans() method.

```js
Translator.trans('Synfony is great');
```

To use it, translation files need to be exposed to the frontend with the following command :
`php bin/console bazinga:js-translation:dump --format=js --merge-domains`  
This needs to be run every time new translation messages are added to files. It is now integrated in the `composer install` command.

### More info
- https://symfony.com/doc/current/translation.html 
- https://github.com/willdurand/BazingaJsTranslationBundle/blob/master/Resources/doc/index.md

## Tables (DataTables)

* Add the class `CJDataTable` to a `<table>` (with `<thead>` and `<tbody>`): it is turned into a DataTable by `public/js/datatables-init.js`. No JavaScript is needed in the template.
* Attributes of the `<table>`: `data-sort` (initial order, JSON), `data-length` (rows per page, 25 by default), `data-state-save` (save the state, `true` by default), `data-responsive` (`true` by default), `data-fixed-columns` (number of fixed columns on the left), `data-no-export` (no export buttons).
* Classes of the `<th>`: `dataTableNoSort`, `dataTableHide`, `dataTableDate`, `dataTableDateFR`, `dataTableDateFR-fin`, `dataTableHeureFR`, `clear-string`.
* Dates: when the template has the raw value, prefer a `data-order` attribute on the cell (e.g. `<td data-order="{{ start | date('Y-m-d') }}">{{ start | date('d/m/Y') }}</td>`) to a `dataTableDateFR` class on the header: the sort does not depend on the displayed format.
* The full documentation is at the top of `public/js/datatables-init.js`; the sort functions of the `dataTable…FR` classes are in `public/js/dataTables.sort.js`.

## AJAX requests

An AJAX request can receive something else than the response of Planno: an error page, or a page returned with status 200 by a reverse proxy (e.g. the Anubis anti-bot challenge). It must never be taken for the expected result.

### Requests

* Always use `$.ajax()` with `dataType: 'json'` (and not `.load()`, `$.get()`, `$.post()`): a response which is not JSON then goes to the `error` callback. Mind the case: `datatype` is ignored by jQuery.
* Do not call `JSON.parse()` in the `success` callback: jQuery has already decoded the response.

### Responses

* Answer in JSON on success: `return $this->json($data);` (an object, an array, a string or a boolean, never an empty body).
* For an HTML fragment inserted into the page, render the template with `return $this->outputJson('template.html.twig');` (`BaseController`), which returns `{"html": "..."}`, and insert `result.html`.
* Return errors as a short plain text message with an error status code (4xx, 5xx), never with status 200 and never as an HTML page (no redirection to the "access denied" page).

### Errors

* In the `error` callbacks, never display `jqXHR.responseText` directly: use `ajaxErrorMessage(jqXHR)` (`public/js/CJScript.js`).
* It returns the message sent by the server when it is plain text, a message asking to reload the page when the response is an HTML page (logged in the browser console), a generic message when the response is empty, and a "session expired" message on HTTP 401 (`LoginListener` returns 401 to AJAX requests without session).

```js
$.ajax({
  url: url('absence-statuses'),
  dataType: 'json',
  data: {...},
  success: function(result) {
    $('#validation-statuses').html(result.html);
  },
  error: function(jqXHR) {
    stackAlert(ajaxErrorMessage(jqXHR), 'error');
    // or with a context: stackAlert('Une erreur est survenue lors de l\'enregistrement.\n' + ajaxErrorMessage(jqXHR), 'error');
  }
});
```

```php
#[Route(path: '/absence-statuses', name: 'absence.statuses', methods: ['GET'])]
public function statuses(Request $request): JsonResponse
{
    // ...
    $this->templateParams([...]);

    return $this->outputJson('common/validation-statuses.html.twig');
}
```

`tests/CodingStandards/AjaxJsonTest.php` fails when an AJAX request does not declare `dataType: 'json'`, or when a jQuery shorthand (`.load()`, `$.get()`, `$.post()`, `$.getJSON()`) is used.

## URLs

Planno can be served under a subdirectory (e.g. `https://example.org/planno/`) or behind a reverse proxy using a path prefix. Never write absolute paths such as `/agent` in links, forms, redirections or AJAX requests: build URLs from the base path.

* **Twig**: `asset()` or `path()`.
  ```twig
  <a href="{{ asset('agent') }}">...</a>
  <form method="get" action="{{ path('holiday.accounts') }}">
  <button onclick="window.location.href='{{ asset('framework') }}'">
  ```
* **JavaScript**: `url()` (`public/js/script.js`), which prefixes the path with the base path (hidden field `#baseURL` of `templates/base.html.twig`).
  ```js
  $.ajax({ url: url('planning/notes'), ... });
  $('#model-selection').load(url('modelform') + params);
  document.location.href = url('workinghour/add/') + id;
  ```
* **PHP controllers**: `$this->redirectToRoute('route.name')`. When an absolute URL is needed during a request (redirection to another server, URL to display), use `$request->getUriForPath('/path')`.
* **Links used outside of the application** (emails, commands): use the stored URL, `$this->config['URL']` or `$config['URL']` in legacy code. It is the only use of this setting.

`tests/CodingStandards/AbsolutePathsTest.php` fails when an absolute path is found in `templates` or `public/js`.
