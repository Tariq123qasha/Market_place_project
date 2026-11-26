<?php

namespace App\Livewire;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Attributes\On;
use Livewire\Component;
use InvalidArgumentException;
use Throwable;

class SmartSelect extends Component
{
    /*
    |--------------------------------------------------------------------------
    | Component Configuration
    |--------------------------------------------------------------------------
    */

    public $model;
  #[Locked]
    public $filterColumn = null;  

    #[Locked]
    public $filterValue = null;  
    public $name;
public $displayFormat = null;
    public $searchColumns = [];

    public $labelColumn;

    public $valueColumn = 'id';

    public $withRelations = [];

    public $placeholder = 'ابحث...';

    public $emptyLabel = 'الكل';

    public $selectedId;

    public $limit = 50;


    /*
    |--------------------------------------------------------------------------
    | Optional Query Filter
    |--------------------------------------------------------------------------
    */




    /*
    |--------------------------------------------------------------------------
    | Component State
    |--------------------------------------------------------------------------
    */

    public $search = '';

    public $items = [];

    public $isOpen = false;


    /*
    |--------------------------------------------------------------------------
    | Mount
    |--------------------------------------------------------------------------
    */

   public function mount(
    $model,
    $name,
    $searchColumns = 'name',
    $labelColumn = 'name',
    $placeholder = 'ابحث...',
    $emptyLabel = 'الكل',
    $selectedId = null,
    $limit = 50,
    $filterColumn = null,
    $filterValue = null,
    $valueColumn = 'id',
    $withRelations = [],
    $displayFormat = null
): void {

    /*
    |--------------------------------------------------------------------------
    | Basic Configuration
    |--------------------------------------------------------------------------
    */

    $this->model = $this->validateModel($model);

    $this->name = trim((string) $name);

    if ($this->name === '') {
        throw new InvalidArgumentException(
            'SmartSelect name cannot be empty.'
        );
    }

    $this->searchColumns = $this->normalizeArray(
        $searchColumns
    );

    $this->labelColumn = trim((string) $labelColumn);

    $this->valueColumn = trim((string) $valueColumn);

    $this->withRelations = $this->normalizeArray(
        $withRelations
    );

    $this->placeholder = $placeholder ?? 'ابحث...';

    $this->emptyLabel = $emptyLabel;

    $this->selectedId = $selectedId;

    $this->limit = max(1, min((int) $limit, 100));

    $this->filterColumn = $filterColumn;

    $this->filterValue = $filterValue;

    $this->displayFormat = $displayFormat;


    /*
    |--------------------------------------------------------------------------
    | Validate Columns
    |--------------------------------------------------------------------------
    */

    $this->validateColumn($this->valueColumn);

    $this->validateColumnPath($this->labelColumn);

    foreach ($this->searchColumns as $column) {
        $this->validateColumnPath($column);
    }


    /*
    |--------------------------------------------------------------------------
    | Extract Relations From Label Column
    |--------------------------------------------------------------------------
    */

    $labelSegments = explode('.', $this->labelColumn);

    if (count($labelSegments) > 1) {

        array_pop($labelSegments);

        $relationPath = implode('.', $labelSegments);

        $this->withRelations[] = $relationPath;
    }


    /*
    |--------------------------------------------------------------------------
    | Extract Relations From Display Format
    |--------------------------------------------------------------------------
    */

    if (filled($this->displayFormat)) {

        preg_match_all(
            '/([a-zA-Z_][a-zA-Z0-9_.]*)/',
            $this->displayFormat,
            $matches
        );

        foreach ($matches[1] as $path) {

            if (!str_contains($path, '.')) {
                continue;
            }

            $segments = explode('.', $path);

            array_pop($segments);

            $relationPath = implode('.', $segments);

            if ($relationPath !== '') {
                $this->withRelations[] = $relationPath;
            }
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Normalize Relations
    |--------------------------------------------------------------------------
    */

    $this->withRelations = array_values(
        array_unique($this->withRelations)
    );


    /*
    |--------------------------------------------------------------------------
    | Validate Relations
    |--------------------------------------------------------------------------
    */

    foreach ($this->withRelations as $relation) {

        $this->validateRelationPath($relation);

    }


    /*
    |--------------------------------------------------------------------------
    | Load Previously Selected Item
    |--------------------------------------------------------------------------
    */

    if ($this->hasSelectedValue()) {

        $this->loadSelectedItem();

    }


    /*
    |--------------------------------------------------------------------------
    | Load Items
    |--------------------------------------------------------------------------
    */

    $this->loadItems();
}


    /*
    |--------------------------------------------------------------------------
    | Validate Eloquent Model
    |--------------------------------------------------------------------------
    */

    protected function validateModel($model): string
    {
        if (
            !is_string($model) ||
            !class_exists($model) ||
            !is_subclass_of($model, Model::class)
        ) {
            throw new InvalidArgumentException(
                'SmartSelect requires a valid Eloquent model class.'
            );
        }

        return $model;
    }


    /*
    |--------------------------------------------------------------------------
    | Normalize Array Configuration
    |--------------------------------------------------------------------------
    */

    protected function normalizeArray($value): array
    {
        if (is_array($value)) {

            $values = $value;

        } else {

            $values = explode(',', (string) $value);

        }

        return array_values(
            array_filter(
                array_map(
                    fn ($item) => trim((string) $item),
                    $values
                ),
                fn ($item) => $item !== ''
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Validate Database Column
    |--------------------------------------------------------------------------
    */

    protected function validateColumn(string $column): void
    {
        if (
            $column === '' ||
            !preg_match(
                '/^[a-zA-Z_][a-zA-Z0-9_]*$/',
                $column
            )
        ) {
            throw new InvalidArgumentException(
                "Invalid SmartSelect column: {$column}"
            );
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Validate Column Path
    |--------------------------------------------------------------------------
    |
    | Examples:
    |
    | name
    | product.name
    | product.category.name
    |
    */

    protected function validateColumnPath(string $path): void
    {
        if ($path === '') {

            throw new InvalidArgumentException(
                'SmartSelect column path cannot be empty.'
            );

        }

        $segments = explode('.', $path);

        foreach ($segments as $segment) {

            $this->validateColumn($segment);

        }
    }


    /*
    |--------------------------------------------------------------------------
    | Validate Relation Path
    |--------------------------------------------------------------------------
    */

    protected function validateRelationPath(string $path): void
    {
        $segments = explode('.', $path);

        $model = app($this->model);

        foreach ($segments as $segment) {

            if (!method_exists($model, $segment)) {

                throw new InvalidArgumentException(
                    "SmartSelect relation [{$segment}] does not exist."
                );

            }

            try {

                $relation = $model->{$segment}();

            } catch (Throwable $exception) {

                throw new InvalidArgumentException(
                    "Invalid SmartSelect relation [{$segment}]."
                );

            }

            if (!$relation instanceof Relation) {

                throw new InvalidArgumentException(
                    "Method [{$segment}] is not an Eloquent relation."
                );

            }

            $model = $relation->getRelated();
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Check Selected Value
    |--------------------------------------------------------------------------
    */

    protected function hasSelectedValue(): bool
    {
        return $this->selectedId !== null
            && $this->selectedId !== '';
    }


    /*
    |--------------------------------------------------------------------------
    | Build Base Query
    |--------------------------------------------------------------------------
    */

    protected function getBaseQuery(): Builder
    {
        /*
         * التحقق من الموديل قبل بناء الاستعلام.
         */

        $this->validateModel($this->model);

        $modelInstance = app($this->model);

        if (!$modelInstance instanceof Model) {

            throw new InvalidArgumentException(
                'Invalid Eloquent model.'
            );

        }


        $query = $modelInstance->newQuery();


        /*
         * تحميل العلاقات المطلوبة.
         */

        if (!empty($this->withRelations)) {

            $query->with($this->withRelations);

        }


        /*
         * الفلتر الاختياري.
         *
         * يدعم:
         * branch_id
         *
         * ويدعم:
         * branch.name
         */

        if (
            filled($this->filterColumn) &&
            $this->filterValue !== null
        ) {

            $filterColumn = trim(
                (string) $this->filterColumn
            );

            $this->validateColumnPath($filterColumn);

            $segments = explode('.', $filterColumn);


            if (count($segments) === 1) {

                $query->where(
                    $filterColumn,
                    $this->filterValue
                );

            } else {

                $column = array_pop($segments);

                $relationPath = implode('.', $segments);

                $this->validateRelationPath($relationPath);

                $query->whereHas(
                    $relationPath,
                    function (Builder $relatedQuery) use ($column) {

                        $relatedQuery->where(
                            $column,
                            $this->filterValue
                        );

                    }
                );

            }
        }

        return $query;
    }


    /*
    |--------------------------------------------------------------------------
    | Apply Search
    |--------------------------------------------------------------------------
    |
    | Supports:
    |
    | name
    | sku
    | product.name
    | product.category.name
    |
    | Supports text and numeric search values.
    |
    */

    protected function applySearch(Builder $query): void
    {
        $search = trim((string) $this->search);

        if ($search === '') {
            return;
        }


        $tokens = preg_split(
            '/\s+/u',
            $search,
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        $tokens = array_values(
            array_unique($tokens)
        );

        $columns = $this->searchColumns;

        if (empty($columns)) {
            return;
        }


        $query->where(
            function (Builder $outerQuery) use (
                $tokens,
                $columns
            ) {

                foreach ($tokens as $token) {

                    $outerQuery->where(
                        function (Builder $innerQuery) use (
                            $token,
                            $columns
                        ) {

                            $pattern = '%' . addcslashes(
                                $token,
                                '%_\\'
                            ) . '%';


                            foreach ($columns as $column) {

                                $segments = explode('.', $column);

                                /*
                                 * عمود مباشر.
                                 */

                                if (count($segments) === 1) {

                                    $innerQuery->orWhere(
                                        $column,
                                        'like',
                                        $pattern
                                    );

                                    continue;
                                }


                                /*
                                 * عمود داخل علاقة.
                                 */

                                $columnName = array_pop($segments);

                                $relationPath = implode('.', $segments);

                                $this->validateRelationPath(
                                    $relationPath
                                );


                                $innerQuery->orWhereHas(
                                    $relationPath,
                                    function (Builder $relatedQuery) use (
                                        $columnName,
                                        $pattern
                                    ) {

                                        $relatedQuery->where(
                                            $columnName,
                                            'like',
                                            $pattern
                                        );

                                    }
                                );

                            }

                        }
                    );

                }

            }
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Get Item Value
    |--------------------------------------------------------------------------
    |
    | القيمة يمكن أن تكون:
    |
    | Integer
    | String
    | UUID
    | Code
    | Foreign Key
    |
    */

    protected function getItemValue(Model $item)
    {
        return $item->getAttribute(
            $this->valueColumn
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Get Item Label
    |--------------------------------------------------------------------------
    */

   protected function getItemLabel(Model $item): string
{
    /*
     * التنسيق الافتراضي:
     * يعرض labelColumn كما كان سابقاً.
     */
    if (blank($this->displayFormat)) {
        $label = data_get($item, $this->labelColumn);

        return filled($label)
            ? (string) $label
            : 'بدون اسم';
    }

    /*
     * التنسيق المخصص:
     * مثال:
     * product.name — label
     */
    $label = str_replace(
        ['product.name', 'label'],
        [
            (string) data_get($item, 'product.name', ''),
            (string) data_get($item, 'label', ''),
        ],
        $this->displayFormat
    );

    return trim($label, " \t\n\r\0\x0B—-");
}


    /*
    |--------------------------------------------------------------------------
    | Load Items
    |--------------------------------------------------------------------------
    */

    public function loadItems(): void
    {
        $query = $this->getBaseQuery();


        /*
         * تطبيق البحث.
         */

        if (
            filled($this->search) &&
            !$this->hasSelectedValue()
        ) {

            $this->applySearch($query);

        }


        /*
         * لا نفرض GROUP BY على valueColumn.
         *
         * لأن الأعمدة والعلاقات قد تختلف من موديل لآخر.
         *
         * كما أن GROUP BY على عمود واحد قد يؤدي
         * إلى أخطاء SQL عند تحميل أعمدة أخرى.
         */


        $this->items = $query
            ->limit($this->limit)
            ->get()
            ->map(function (Model $item) {

                return [

                    'id' => $this->getItemValue($item),

                    'name' => $this->getItemLabel($item),

                ];

            })
            ->filter(
                fn ($item) => $item['id'] !== null
            )
            ->values()
            ->toArray();
    }


    /*
    |--------------------------------------------------------------------------
    | Load Selected Item
    |--------------------------------------------------------------------------
    */

    protected function loadSelectedItem(): void
    {
        $item = $this->getBaseQuery()
            ->where(
                $this->valueColumn,
                $this->selectedId
            )
            ->first();


        if (!$item) {

            $this->selectedId = null;

            $this->search = '';

            return;
        }


        $this->search = $this->getItemLabel($item);
    }


    /*
    |--------------------------------------------------------------------------
    | Search Updated
    |--------------------------------------------------------------------------
    */

    public function updatedSearch(): void
    {
        $this->selectedId = null;

        $this->isOpen = true;

        $this->loadItems();
    }


    /*
    |--------------------------------------------------------------------------
    | Open Dropdown
    |--------------------------------------------------------------------------
    */

    public function openDropdown(): void
    {
        $this->isOpen = true;

        $this->loadItems();
    }


    /*
    |--------------------------------------------------------------------------
    | Close Dropdown
    |--------------------------------------------------------------------------
    */

    public function closeDropdown(): void
    {
        $this->isOpen = false;
    }


    /*
    |--------------------------------------------------------------------------
    | Select Item
    |--------------------------------------------------------------------------
    */

    public function selectItem($id): void
    {
        $item = $this->getBaseQuery()
            ->where(
                $this->valueColumn,
                $id
            )
            ->first();


        if (!$item) {

            $this->dispatch(
                'toast',
                message: 'العنصر المحدد غير متاح.',
                type: 'error'
            );

            $this->loadItems();

            return;
        }


        /*
         * الاحتفاظ بالقيمة الأصلية.
         *
         * لا نحولها إلى Integer أو String يدوياً.
         */

        $this->selectedId = $this->getItemValue($item);

        $this->search = $this->getItemLabel($item);

        $this->isOpen = false;


        /*
         * الحفاظ على الحدث الأصلي.
         */

        $this->dispatch(
            'smart-select-changed',
            name: $this->name,
            value: $this->search,
            selectedId: $this->selectedId
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Clear Selection
    |--------------------------------------------------------------------------
    */

    public function clearSelection(): void
    {
        $this->selectedId = null;

        $this->search = '';

        $this->isOpen = false;

        $this->loadItems();


        $this->dispatch(
            'smart-select-changed',
            name: $this->name,
            value: '',
            selectedId: null
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Set Selection From External Event
    |--------------------------------------------------------------------------
    */

    #[On('smart-select-set')]
    public function setSelection($name, $selectedId): void
    {
        if ($this->name !== $name) {
            return;
        }


        $item = $this->getBaseQuery()
            ->where(
                $this->valueColumn,
                $selectedId
            )
            ->first();


        if (!$item) {

            $this->selectedId = null;

            $this->search = '';

            $this->isOpen = false;

            $this->loadItems();

            return;
        }


        $this->selectedId = $this->getItemValue($item);

        $this->search = $this->getItemLabel($item);

        $this->isOpen = false;

        $this->loadItems();


        $this->dispatch(
            'smart-select-changed',
            name: $this->name,
            value: $this->search,
            selectedId: $this->selectedId
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Reset Selection From External Event
    |--------------------------------------------------------------------------
    */

    #[On('smart-select-reset')]
    public function resetSelection($name): void
    {
        if ($this->name !== $name) {
            return;
        }


        $this->selectedId = null;

        $this->search = '';

        $this->isOpen = false;

        $this->loadItems();


        $this->dispatch(
            'smart-select-changed',
            name: $this->name,
            value: '',
            selectedId: null
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Render
    |--------------------------------------------------------------------------
    */

    public function render()
    {
        return view('livewire.smart-select');
    }
}