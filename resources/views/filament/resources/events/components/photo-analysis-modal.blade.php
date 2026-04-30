<div style="display: flex; flex-wrap: wrap; gap: 1.5rem; align-items: flex-start;">
    <!-- Cột trái: Ảnh và Bounding Boxes (50%) -->
    <div style="flex: 1 1 400px; min-width: 0;">
        <div style="position: relative; margin-left: auto; margin-right: auto; border-radius: 0.75rem; border: 1px solid #e5e7eb; background-color: #f3f4f6; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); overflow: hidden; aspect-ratio: {{ $photo->width / $photo->height }}; max-height: 500px; width: auto;">
            <img src="{{ Storage::disk('public')->url($photo->path) }}" 
                 style="height: 100%; width: 100%; object-fit: contain;" alt="Ảnh gốc">
            
            @foreach($tags as $tag)
                <div 
                    class="analysis-box-group"
                    style="position: absolute; border: 2px solid #3b82f6; background-color: rgba(59, 130, 246, 0.1); left: {{ $tag->x_percent }}%; top: {{ $tag->y_percent }}%; width: {{ $tag->width_percent }}%; height: {{ $tag->height_percent }}%; cursor: pointer; transition: all 0.2s;"
                >
                    <div class="analysis-box-label" style="position: absolute; top: -24px; left: 0; white-space: nowrap; border-radius: 0.25rem; background-color: #2563eb; padding: 2px 8px; font-size: 10px; color: #ffffff; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); z-index: 10; display: none;">
                        {{ $tag->label }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Cột phải: Bảng kết quả (50%) -->
    <div style="flex: 1 1 400px; min-width: 0; display: flex; flex-direction: column; height: 500px;">
        <p class="mb-2 text-xs text-gray-500 italic">Di chuột vào khung ảnh để xem tên thành viên</p>
        <div class="flex-1 rounded-lg bg-white dark:bg-gray-900 custom-table-container">
            <table class="w-full text-left text-sm custom-analysis-table">
                <thead class="sticky top-0">
                    <tr>
                        <th>STT</th>
                        <th>Thành viên</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($tags as $index => $tag)
                        <tr>
                            <td class="text-gray-500 font-medium">
                                {{ $index + 1 }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-4">
                                    <div class="flex-shrink-0" style="width: 60px; height: 80px;">
                                        @if($tag->face_crop_path)
                                            <img src="{{ Storage::disk('public')->url($tag->face_crop_path) }}" 
                                                 style="width: 60px; height: 80px;"
                                                 class="rounded-md object-cover border border-primary-500 shadow-sm"
                                                 title="Khuôn mặt 3x4">
                                        @elseif($tag->member && $tag->member->memberPhotos->first())
                                            <img src="{{ Storage::disk('public')->url($tag->member->memberPhotos->first()->photo_path) }}" 
                                                 style="width: 60px; height: 80px;"
                                                 class="rounded-md object-cover border border-gray-200 shadow-sm"
                                                 title="{{ $tag->label }}">
                                        @else
                                            <div style="width: 60px; height: 80px;" 
                                                 class="rounded-md bg-gray-50 flex items-center justify-center text-xs text-gray-300 border border-dashed border-gray-200 font-mono">
                                                3x4
                                            </div>
                                        @endif
                                    </div>
                                    <div class="flex flex-col gap-0.5">
                                        <span class="font-semibold text-gray-800 dark:text-gray-100 leading-tight">{{ $tag->label }}</span>
                                        <span class="text-[11px] text-gray-500 font-medium px-1.5 py-0.5 bg-gray-100 dark:bg-gray-800 rounded w-fit">
                                            ID: {{ $tag->member->code ?? 'N/A' }}
                                        </span>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="custom-empty-state">
                                <div class="custom-empty-state-content">
                                    <span class="text-sm">Chưa có dữ liệu phân tích cho ảnh này</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    .custom-analysis-table {
        border-collapse: separate;
        border-spacing: 0;
    }
    .custom-table-container {
        border: 1px solid rgba(229, 231, 235, 1);
        border-radius: 0.5rem;
        overflow-y: auto;
    }
    .dark .custom-table-container {
        border-color: rgba(55, 65, 81, 1);
        background-color: rgba(17, 24, 39, 1);
    }
    .custom-analysis-table th {
        background-color: rgba(249, 250, 251, 1);
        padding: 0.75rem 1rem;
        font-weight: 600;
        text-align: left;
        border-bottom: 1px solid rgba(229, 231, 235, 1);
        color: rgba(55, 65, 81, 1);
    }
    .dark .custom-analysis-table th {
        background-color: rgba(31, 41, 55, 1);
        border-bottom-color: rgba(55, 65, 81, 1);
        color: rgba(229, 231, 235, 1);
    }
    .custom-analysis-table td {
        padding: 0.75rem 1rem;
        border-bottom: 1px solid rgba(243, 244, 246, 1);
    }
    .dark .custom-analysis-table td {
        border-bottom-color: rgba(55, 65, 81, 1);
    }
    .custom-analysis-table tbody tr:hover {
        background-color: rgba(249, 250, 251, 1);
    }
    .dark .custom-analysis-table tbody tr:hover {
        background-color: rgba(31, 41, 55, 0.5);
    }
    .custom-empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: rgba(107, 114, 128, 1);
        font-style: italic;
    }
    .custom-empty-state-content {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
    }
    
    /* Hover effects for analysis boxes */
    .analysis-box-group:hover {
        background-color: rgba(59, 130, 246, 0.3) !important;
    }
    .analysis-box-group:hover .analysis-box-label {
        display: block !important;
    }
</style>
