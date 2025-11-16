@extends('tasks.layout')

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Danh sách công việc</h5>
            <div class="d-flex gap-2">
                <a href="{{ route('tasks.create') }}" class="btn btn-sm btn-primary">Thêm Task</a>
                @if(request()->has('search') || request()->has('sort_option') || request()->has('status'))
                    <a href="{{ route('tasks.index') }}" class="btn btn-sm btn-danger">Xóa bộ lọc</a>
                @endif
                <a href="{{ route('tasks.trash') }}" class="btn btn-sm btn-danger">Thùng rác</a>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('tasks.index') }}" class="row g-3 align-items-end">

                <!-- SEARCH -->
                <div class="col-md-4">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search..." value="{{ request('search') }}">
                </div>

                <!-- SORT -->
                <div class="col-md-3">
                    <select name="sort_option" class="form-select">
                        <option value="">-- Sắp xếp theo --</option>
                        <option value="due_date_asc" @if(request('sort_option') === 'due_date_asc') selected @endif>Sắp đến hạn cuối</option>
                        <option value="due_date_desc" @if(request('sort_option') === 'due_date_desc') selected @endif>Chưa đến hạn cuối</option>
                        <option value="created_ad_desc" @if(request('sort_option') === 'created_ad_desc') selected @endif>Ngày tạo mới nhất</option>
                        <option value="created_ad_asc" @if(request('sort_option') === 'created_ad_asc') selected @endif>Ngày tạo cũ nhất</option>
                    </select>
                </div>

                <!-- FILTER (CATEGORY) -->
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">-- Lọc theo trạng thái --</option>
                        <option value="0" @if(request('status') === '0') selected @endif>Chưa làm</option>
                        <option value="1" @if(request('status') === '1') selected @endif>Đang làm</option>
                        <option value="2" @if(request('status') === '2') selected @endif>Hoàn thành</option>
                    </select>
                </div>

                <!-- BUTTON -->
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Apply</button>
                </div>

            </form>

            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Công việc</th>
                        <th>Hạn chót</th>
                        <th>Trạng thái</th>
                        <th></th>
                        <th>Thời gian tạo</th>
                        <th>Người tạo</th>
                        <th class="text-end">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Demo static -->
                    @forelse ($tasks as $task)
                        <tr data-id="{{ $task->id }}">
                            <td>{{ $task->id }}</td>
                            <td>{{ $task->title }}</td>
                            <td>{{ $task->due_date }}</td>
                            <td>
                                @switch($task->status)
                                    @case(0)
                                        <span class="badge bg-secondary badge-status">Chưa bắt đầu</span>
                                        @break
                                    @case(1)
                                        <span class="badge bg-warning text-dark badge-status">Đang làm</span>
                                        @break
                                    @case(2)
                                        <span class="badge bg-success badge-status">Hoàn thành</span>
                                        @break
                                    @default
                                        <span class="badge bg-info text-dark">Không xác định</span>
                                    @break
                                @endswitch
                            </td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">Đổi trạng thái</button>
                                    <ul class="dropdown-menu"> 
                                        <li><a class="dropdown-item change-status" data-status="0" href="#">Chưa bắt đầu</a></li>
                                        <li><a  class="dropdown-item change-status" data-status="1" href="">Đang làm</a></li>
                                        <li><a class="dropdown-item change-status" data-status="2" href="">Hoàn thành</a></li>
                                    </ul>
                                </div>
                            </td>
                            <td>
                                {{ $task->created_at->format('d-m-Y') }}
                            </td>
                            <td>
                                {{ $task->user ? $task->user->name : 'N/A' }}
                            </td>
                            <td class="text-end">
                                <a href="{{ route('tasks.show', $task->id) }}" class="btn btn-sm btn-info text-white">Xem</a>
                                <a href="{{ route('tasks.edit', $task->id) }}" class="btn btn-sm btn-warning">Sửa</a>
                                <form action="{{ route('tasks.destroy', $task->id) }}" method="POST" class="d-inline" 
                                    style="display:inline-block;"
                                    onsubmit="return confirm('Bạn có chắc chắn muốn xóa công việc này không?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                                </form>
                            </td>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">Không có công việc nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div>
                {{ $tasks->links('vendor.pagination.bootstrap-5') }}
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            $('.change-status').on('click', function(e) {
                e.preventDefault();
                
                const taskRow = $(this).closest('tr');
                const taskId = taskRow.data('id');
                const newStatus = $(this).data('status');

                $.ajax({
                    url: `/task/${taskId}/status`,
                    type: 'PATCH',
                    data: {
                        status: newStatus,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        // Cập nhật giao diện sau khi thay đổi trạng thái thành công
                        if (response.success) {
                            const badge = taskRow.find('.badge-status');
                            let badgeText = '';
                            let badgeClass = 'badge';

                            switch(newStatus) {
                                case 0:
                                    badge.removeClass().addClass('badge bg-secondary badge-status').text('Chưa bắt đầu');
                                    break;
                                case 1:
                                    badge.removeClass().addClass('badge bg-warning text-dark badge-status').text('Đang làm');
                                    break;
                                case 2:
                                    badge.removeClass().addClass('badge bg-success badge-status').text('Hoàn thành');
                                    break;
                                default:
                                    badge.removeClass().addClass('badge bg-info text-dark').text('Không xác định');
                                    break;
                            }
                            toastr.success(response.message);
                        }
                    },
                    error: function(error) {
                        toastr.error('Đã có lỗi xảy ra khi cập nhật trạng thái.');
                    }
                });
            });
        });
    </script>
@endpush