# Bug Report & Propuesta de Solución para `idei/usim`: `<select>` resetea su valor a la primera opción al actualizar `options` en un diff incremental

- **Paquete afectado:** `idei/usim`
- **Versión observada:** `3.8.1`
- **Severidad:** Alta (corrupción silenciosa de datos al editar registros en pantallas CRUD / Master-Detail con campos `Select`)
- **Fecha:** 2026-12-18

---

## 1. Resumen del problema

En cualquier pantalla que utilice `InteractsWithMasterDetail` (generada por `usim:crud` o personalizada) con un componente `Select` poblado en `initializeDetailRelations()` (por ejemplo mediante `loadSelectOptionsFromEnum()` o `loadSelectOptionsFromService()`):

1. Al seleccionar un registro existente para editar o visualizar (por ejemplo, un artículo con `status = "published"`), el backend envía correctamente `"value": "published"` en el diff incremental, pero **el `<select>` en el navegador termina mostrando siempre la primera opción habilitada** (en nuestro caso, `"Borrador"` / `"draft"`).
2. Si el usuario edita otro campo (título, contenido, imagen) y guarda sin advertir que el selector volvió a `"Borrador"`, **sobrescribe el estado real del registro con la primera opción del `<select>`**.
3. Además, si la pantalla tiene `refresh.on_focus: true` (valor por defecto en los stubs CRUD), simplemente cambiar de pestaña y volver dispara `onRefresh(['source' => 'focus'])`, lo que vuelve a enviar `options` sin `value` y **también resetea el `<select>` a la primera opción**, descartando incluso la selección que el usuario estaba editando.

---

## 2. Escenario de reproducción

### Configuración mínima

- Enum `ArticleStatus` con casos `draft` (`"Borrador"`), `review` (`"En revisión"`), `published` (`"Publicado"`), `archived` (`"Archivado"`).
- Pantalla Master-Detail con `InteractsWithMasterDetail` (ocurre por igual en `ItemList`, `Table` drill-down y `CardGrid` drill-down):

```php
protected function initializeDetailRelations(): void
{
    $this->loadSelectOptionsFromEnum($this->sel_status, ArticleStatus::class);
}

protected function hydrateDetailFields(object $dto): void
{
    $this->sel_status->value((string) $dto->status);
}
```

### Pasos para reproducir

1. Cargar la pantalla (`GET /api/ui/...`). `sel_status` se renderiza con las 4 opciones y placeholder `disabled` (`"Seleccionar Status..."`).
2. Seleccionar un registro cuyo `status` sea `"published"` (`POST /api/ui-event`, acción `item_selected`).
3. Observar el diff JSON devuelto por el backend para `sel_status`:

```json
{
  "value": "published",
  "error_message": null,
  "options": [
    { "value": "draft", "label": "Borrador" },
    { "value": "review", "label": "En revisión" },
    { "value": "published", "label": "Publicado" },
    { "value": "archived", "label": "Archivado" }
  ],
  "type": "select"
}
```

4. Observar el `<select>` en el DOM: muestra **"Borrador"** (`value = "draft"`) en lugar de **"Publicado"** (`value = "published"`).
5. De manera análoga, al cambiar de pestaña y volver (`on_focus: true`), el diff devuelto para `sel_status` es:

```json
{
  "options": [
    { "value": "draft", "label": "Borrador" },
    { "value": "review", "label": "En revisión" },
    { "value": "published", "label": "Publicado" },
    { "value": "archived", "label": "Archivado" }
  ],
  "type": "select"
}
```

Y el `<select>` vuelve a resetearse a **"Borrador"**.

---

## 3. Análisis técnico de las causas raíz

El comportamiento surge de tres problemas encadenados dentro de `idei/usim`:

### 3.1. Causa principal (Frontend): fallback legacy en `ui-renderer.js` pisa el update modular de `Select`

**Archivo:** `resources/assets/js/ui-renderer.js` (publicado en `public/vendor/idei/usim/js/ui-renderer.js`)

En `updateComponent(element, changes)`:

1. **Líneas 2693–2698**: delega correctamente la actualización al componente modular `UsimSelectComponent.update(changes)`:
   ```js
   if (componentId && this.components) {
       const component = this.components.get(String(componentId));
       if (component && typeof component.update === 'function') {
           component.update(changes);
       }
   }
   ```
   `UsimSelectComponent.update(changes)` renderiza las opciones y aplica `this.selectElement.value = "published"`. En este punto, el `<select>` tiene el estado correcto (`"Publicado"`).

2. **Línea 2777**: calcula `handledByComponentUpdate` y lo utiliza para evitar pisar `changes.text`, `changes.label` y `changes.existing_file`.

3. **Líneas 3159–3191 (BUG)**: el bloque legacy de `changes.options` **no verifica `!handledByComponentUpdate`** y además **reconstruye todos los `<option>` sin preservar ni aplicar `value` / `selected`**:
   ```js
   // Options (selects)
   if (changes.options !== undefined) {
       const select = element.querySelector('select') || (element.tagName === 'SELECT' ? element : null);
       if (select) {
           // Clear existing options (except placeholder if exists)
           const placeholder = select.querySelector('option[disabled][value=""]');
           select.innerHTML = '';

           // Re-add placeholder if it existed
           if (placeholder) {
               select.appendChild(placeholder);
           }

           // Add new options (support both array and object formats)
           if (Array.isArray(changes.options)) {
               changes.options.forEach(opt => {
                   const option = document.createElement('option');
                   option.value = opt.value;
                   option.textContent = opt.label;
                   select.appendChild(option);
               });
           } else {
               ...
           }
       }
   }
   ```
   Como `UsimSelectComponent.renderOptions()` había dejado `placeholder.selected = false` (porque `this.config.value` era `"published"`), al ejecutar `select.innerHTML = ''`, reinsertar `placeholder` (`disabled`) y agregar las opciones nuevas sin `selected = true`, la especificación HTML fuerza al navegador a seleccionar la **primera opción no deshabilitada** (`"draft"` / `"Borrador"`).

4. **Líneas 3193–3210 (BUG relacionado)**: el bloque legacy `if (changes.placeholder !== undefined)` tampoco verifica `!handledByComponentUpdate` y, si no existía un `<option disabled value="">`, crea uno con `placeholder.selected = true`, lo que también puede alterar la selección activa.

### 3.2. Causa secundaria (Frontend): `UsimSelectComponent.update()` puede pisar la selección local del DOM cuando llegan `options` sin `value`

**Archivo:** `resources/assets/js/components/select/index.js` (líneas 183–237)

```js
Object.assign(this.config, changes);
...
if (changes.options !== undefined) {
    this.renderOptions(changes.options);
}

if (changes.value !== undefined && this.selectElement) {
    ...
}
```

- Cuando el usuario cambia el valor de un `<select>` en el navegador (sin `on_change`), cambia `this.selectElement.value` en el DOM, pero `this.config.value` sigue teniendo el valor previo enviado por el servidor.
- Si luego llega un diff que actualiza solo `options` (sin `value`, por ejemplo al refrescar relaciones 1:N en `on_focus`), `renderOptions()` lee `this.config.value` y sobreescribe lo que el usuario había seleccionado en el DOM.
- Además, si llega `changes.placeholder` sin `changes.options`, `UsimSelectComponent.update()` guarda `this.config.placeholder` pero no actualiza el `<option disabled value="">` existente en el DOM.

### 3.3. Causa contribuyente (Backend): `options` se marca como *dirty* aunque no haya cambiado

**Archivos:**
- `src/Concerns/InteractsWithMasterDetail.php` (`onItemSelected` L192, `onStartCreate` L329, `refreshView` L734, `loadSelectOptionsFromService` L498–511, `loadSelectOptionsFromEnum` L518–534)
- `src/Components/Select.php` (`options()` L114–117)
- `src/Support/Lifecycle/ComponentTreeStateSynchronizer.php` (`mergeDirtyComponentChanges` L318–333)

En cada `onItemSelected()` y `refreshView()` (incluido `on_focus`), `InteractsWithMasterDetail` llama a `initializeDetailRelations()`, que llama a `$select->options($options)`.
`Select::options()` invoca incondicionalmente `$this->setConfig('options', $options)`, agregando `'options'` a `$this->dirtyKeys` aun cuando `$options === $this->config['options']`.
Luego `ComponentTreeStateSynchronizer::mergeDirtyComponentChanges()` incluye en el diff toda clave presente en `dirtyKeys`, independientemente de si su valor cambió respecto a `$oldUI`.

Esto genera tráfico innecesario en cada clic/foco (re-enviando todas las opciones de cada `Select` relacional o de enum) y dispara el bug del renderer en cada interacción.

---

## 4. Propuesta de solución para el paquete `idei/usim`

Se recomienda aplicar los 3 ajustes en conjunto para resolver tanto el bug crítico del renderer como los casos borde de sincronización y el ruido en los diffs.

### Fix 1 (Crítico): Respetar `handledByComponentUpdate` y preservar valor en `ui-renderer.js`

**Archivo:** `resources/assets/js/ui-renderer.js` (líneas 3159–3210)

1. Evitar ejecutar los bloques fallback de `changes.options` y `changes.placeholder` cuando el componente modular ya implementa `update()` (`!handledByComponentUpdate`), tal como ya hacen `changes.text`, `changes.label` y `changes.existing_file`.
2. Como defensa adicional para el fallback legacy (si alguna app usa un select sin componente modular), preservar `previousValue` / `changes.value` después de reconstruir las opciones.

```js
// Options (selects fallback when component does not define update())
if (changes.options !== undefined && !handledByComponentUpdate) {
    const select = element.querySelector('select') || (element.tagName === 'SELECT' ? element : null);
    if (select) {
        const previousValue = select.multiple
            ? Array.from(select.selectedOptions).map(opt => opt.value)
            : select.value;

        const placeholder = select.querySelector('option[disabled][value=""]');
        select.innerHTML = '';

        if (placeholder) {
            select.appendChild(placeholder);
        }

        if (Array.isArray(changes.options)) {
            changes.options.forEach(opt => {
                const option = document.createElement('option');
                option.value = opt.value !== undefined ? String(opt.value) : '';
                option.textContent = opt.label !== undefined ? String(opt.label) : option.value;
                select.appendChild(option);
            });
        } else if (changes.options && typeof changes.options === 'object') {
            for (const [value, label] of Object.entries(changes.options)) {
                const option = document.createElement('option');
                option.value = value;
                option.textContent = String(label);
                select.appendChild(option);
            }
        }

        const targetValue = changes.value !== undefined ? changes.value : previousValue;
        if (select.multiple && Array.isArray(targetValue)) {
            Array.from(select.options).forEach(opt => {
                opt.selected = targetValue.some(v => String(v) === String(opt.value));
            });
        } else if (targetValue !== undefined && targetValue !== null) {
            select.value = String(targetValue);
        }
    }
}

// Placeholder (selects fallback when component does not define update())
if (changes.placeholder !== undefined && !handledByComponentUpdate) {
    const select = element.querySelector('select') || (element.tagName === 'SELECT' ? element : null);
    if (select) {
        let placeholder = select.querySelector('option[disabled][value=""]');
        if (placeholder) {
            placeholder.textContent = changes.placeholder;
        } else {
            placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = changes.placeholder;
            placeholder.disabled = true;
            if (!select.value) {
                placeholder.selected = true;
            }
            select.insertBefore(placeholder, select.firstChild);
        }
    }
}
```

### Fix 2 (Recomendado): Preservar selección del DOM y sincronizar `placeholder` en `UsimSelectComponent`

**Archivo:** `resources/assets/js/components/select/index.js`

1. En `render()`, registrar un listener `change` ligero (incluso si no hay `on_change` backend) o leer la selección actual del DOM en `update()` cuando `changes.options !== undefined && changes.value === undefined`, para que un refresco de opciones no sobrescriba una selección que el usuario aún no guardó.
2. En `update()`, si `changes.placeholder !== undefined` y no viene `changes.options`, actualizar el texto del `<option disabled value="">` existente en el DOM.

```js
update(changes) {
    if (!changes || typeof changes !== 'object') return;

    const currentDomValue = this.selectElement
        ? (this.selectElement.multiple
            ? Array.from(this.selectElement.selectedOptions).map(opt => opt.value)
            : this.selectElement.value)
        : undefined;

    Object.assign(this.config, changes);

    // Si llegan options sin value explícito, preservar la selección actual del DOM
    if (changes.options !== undefined && changes.value === undefined && currentDomValue !== undefined) {
        this.config.value = currentDomValue;
    }

    // ... label, multiple ...

    if (changes.placeholder !== undefined && changes.options === undefined && this.selectElement && !this.config.multiple) {
        const placeholderEl = this.selectElement.querySelector('option[disabled][value=""]');
        if (placeholderEl) {
            placeholderEl.textContent = changes.placeholder ?? '';
        }
    }

    if (changes.options !== undefined) {
        this.renderOptions(changes.options);
    }

    if (changes.value !== undefined && this.selectElement) {
        if (this.config.multiple && Array.isArray(changes.value)) {
            Array.from(this.selectElement.options).forEach(opt => {
                opt.selected = changes.value.some(v => String(v) === String(opt.value));
            });
        } else {
            this.selectElement.value = changes.value ?? '';
        }
    }
    // ... resto sin cambios ...
}
```

### Fix 3 (Optimización Backend): No marcar `options` como *dirty* si no cambiaron

**Archivo:** `src/Components/Select.php` (y/o `src/Concerns/InteractsWithMasterDetail.php`)

En `Select::options(array $options)`:

```php
public function options(array $options): self
{
    if (($this->config['options'] ?? null) === $options) {
        return $this;
    }

    return $this->setConfig('options', $options);
}
```

> **Nota sobre compatibilidad:**
> - En el render inicial (`reload: true`), `buildDiffResponse` compara contra `[]`, por lo que `options` se incluye siempre en el payload inicial aunque no esté en `dirtyKeys`.
> - Si una relación 1:N (`loadSelectOptionsFromService`) agrega, modifica o elimina un registro, `$options !== $this->config['options']` será `true` y sí se emitirá en el diff (y gracias al Fix 1 y Fix 2, el `<select>` mantendrá correctamente su `value`).
> - Si las opciones son idénticas (por ejemplo un `BackedEnum` o un catálogo sin cambios), no se genera diff redundante en cada `item_selected` ni en cada `refresh` por `on_focus`.

---

## 5. Tests sugeridos para validar la corrección en `idei/usim`

### Backend (Pest)

1. **`Select::options()` idempotente:** verificar que llamar a `$select->options($sameOptions)` tras limpiar `dirtyKeys` no agrega `'options'` a `$select->getDirtyKeys()`, mientras que llamar con opciones distintas sí lo agrega.
2. **`InteractsWithMasterDetail` + `BackedEnum`:** verificar que al ejecutar `item_selected` sobre un registro con estado distinto al primero (ej. `published`), `sel_status` emite `value: 'published'` y no re-emite `options` si no cambiaron.
3. **`InteractsWithMasterDetail` + relación 1:N dinámica:** verificar que si se agrega una opción nueva en el servicio relacionado y se dispara `item_selected` o `refresh`, `options` sí se emite junto con `value` y el estado del componente queda sincronizado.

### Frontend (JS / E2E)

1. Aplicar un diff incremental `{ options: [...], value: 'published', type: 'select' }` vía `globalRenderer.updateComponent(...)` sobre un `UsimSelectComponent` ya montado y comprobar que `select.value === 'published'` (y no `'draft'`).
2. Seleccionar manualmente `'review'` en el `<select>` (sin `on_change`), aplicar un diff `{ options: [...], type: 'select' }` sin `value` y comprobar que `select.value` permanece en `'review'`.
3. Verificar que al aplicar `{ value: '', type: 'select' }` (modo creación `onStartCreate`), vuelve a mostrarse el placeholder deshabilitado (`select.value === ''`).

### Checklist de publicación y actualización en apps consumidoras

- Validar sintaxis JS con `node --check resources/assets/js/ui-renderer.js` y `node --check resources/assets/js/components/select/index.js`.
- Registrar el fix en `CHANGELOG.md` bajo `### Fixed` y liberar versión patch (ej. `v3.8.2`).
- En las aplicaciones consumidoras, tras `composer update idei/usim`, ejecutar `php artisan vendor:publish --tag=usim-assets --force` para actualizar `public/vendor/idei/usim/js/ui-renderer.js` y `public/vendor/idei/usim/js/components/select/index.js`.

---

## 6. Workaround temporal aplicado en `EditorialApp`

Sin modificar ningún archivo dentro de `vendor/idei/usim/` ni `public/vendor/idei/usim/`, en `EditorialApp` se agregó temporalmente una guarda en `initializeDetailRelations()` de las screens `ArticleManager`, `ArticleTable` y `ArticleGallery` para solo invocar `$this->sel_status->options(...)` cuando las opciones difieran de las ya cargadas. Una vez liberado e instalado el fix en `idei/usim`, podrá volver a utilizarse directamente `$this->loadSelectOptionsFromEnum($this->sel_status, ArticleStatus::class)`.
