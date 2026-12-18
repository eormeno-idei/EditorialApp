<?php

declare(strict_types=1);

/**
 * USIM Customizable CRUD Stub: UIRequest with DTO Mapping
 */

namespace App\UI\Requests\Editorial;

use App\DTOs\Editorial\ArticleDTO;
use App\Enums\ArticleStatus;
use Illuminate\Validation\Rule;
use Idei\Usim\Http\Requests\UIRequest;

/**
 * @property string $title
 * @property string $status
 * @property ?string $publishedAt
 * @property bool $featured
 * @property string $content
 */
class SaveArticleManagerRequest extends UIRequest
{
    public protected(set) string $title = '';

    public protected(set) string $status = '';

    public protected(set) ?string $publishedAt = null;

    public protected(set) bool $featured = true;

    public protected(set) string $content = '';

    /**
     * Map clean DTO attribute names to Screen UI component names for automatic error binding.
     *
     * @var array<string, string>
     */
    protected array $map = [
        'title' => 'input_title',
        'status' => 'sel_status',
        'publishedAt' => 'input_published_at',
        'featured' => 'chk_featured',
        'content' => 'rte_content',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => is_scalar($raw = $this->input('title')) ? trim((string) $raw) : '',
            'status' => is_scalar($raw = $this->input('status')) ? trim((string) $raw) : '',
            'publishedAt' => ($raw = $this->input('publishedAt')) === null || (is_string($raw) && trim($raw) === '') ? null : (is_string($raw) ? trim($raw) : $raw),
            'featured' => filter_var($this->input('featured', false), FILTER_VALIDATE_BOOLEAN),
            'content' => is_scalar($raw = $this->input('content')) ? trim((string) $raw) : '',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'status' => ['required', Rule::enum(ArticleStatus::class)],
            'publishedAt' => 'nullable|date',
            'featured' => 'boolean',
            'content' => 'required|string|max:50000',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => $this->t('.attributes.title'),
            'status' => $this->t('.attributes.status'),
            'publishedAt' => $this->t('.attributes.published_at'),
            'featured' => $this->t('.attributes.featured'),
            'content' => $this->t('.attributes.content'),
        ];
    }

    public function errorToastMessage(): ?string
    {
        return $this->t('.toast.fix_errors');
    }

    /**
     * Build an immutable detail DTO from the validated request values.
     *
     * @param  array<string, mixed>  $overrides
     */
    public function toDetailDto(int|string|null $id = null, array $overrides = []): ArticleDTO
    {
        $validated = array_merge($this->validatedData, $overrides);

        return new ArticleDTO(
            id: $id,
            cover: isset($validated['cover']) && is_scalar($validated['cover']) && (string) $validated['cover'] !== '' ? (string) $validated['cover'] : null,
            title: isset($validated['title']) && is_scalar($validated['title']) ? (string) $validated['title'] : '',
            status: isset($validated['status']) && is_scalar($validated['status']) ? (string) $validated['status'] : '',
            publishedAt: isset($validated['publishedAt']) && is_scalar($validated['publishedAt']) && (string) $validated['publishedAt'] !== '' ? (string) $validated['publishedAt'] : null,
            featured: (bool) ($validated['featured'] ?? false),
            content: isset($validated['content']) && is_scalar($validated['content']) ? (string) $validated['content'] : '',
        );
    }
}
