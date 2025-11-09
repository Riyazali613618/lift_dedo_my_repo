@include('app-admin.header')
<!-- Header End -->
<!-- Begin Left Navigation -->
@include('app-admin.sidebar')
<!-- Left Navigation End -->
<!-- Begin main content -->
<div class="main-content">
    <!-- content -->
    <div class="page-content">
        <!-- page header -->
        <div class="page-title-box">
            <div class="container-fluid">
                <div class="page-title dflex-between-center">
                    <h3 class="mb-1 font-weight-bold">Zone Master Table</h3>
                    <ol class="breadcrumb mb-0 mt-1">
                        <li class="breadcrumb-item">
                            <a href="{{ url('/home') }}">
                                <i class="bx bx-home fs-xs"></i>
                            </a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="{{ url('customer-zone-master') }}">
                                Zone Master List
                            </a>
                        </li>

                    </ol>
                </div>
                <a href="#" onclick="GoBackWithRefresh();return false;">
                    <h3 class="mb-1 font-weight-bold"><u>Back</u></h3>
                </a>
            </div>
        </div>
        <div class="page-content-wrapper mt--45">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title" style="float: right;">
                                    <a href="{{ route('create-zone') }}" class="btn btn-primary waves-effect waves-light" data-effect="wave">
                                        <i class="bx bx-plus bx-flashing"></i> Add New Zone
                                    </a>
                                </h5>
                            </div>
                            <div class="card-body">
                                @if (session()->has('status'))
                                    <div class="alert alert-success">
                                        <button type="button" class="close" data-dismiss="alert">×</button>
                                        {{ session()->get('status') }}
                                    </div>
                                @endif
                                <table id="datatable-buttons" class="table table-striped dt-responsive nowrap w-100">
                                    <thead>
                                        <tr>
                                            <th>Id</th>
                                            <th>Address</th>
                                            <th>Latitude</th>
                                            <th>Longitude</th>                                           
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $i = 1; ?>
                                        @forelse ($all_data as $data)
                                                <tr>
                                                    <td>{{ $i }}</td>
                                                    <td>{{$data->address}}</td>                                                
                                                    <td>{{ $data->lat }}</td>
                                                    <td>{{ $data->lng }}</td>
                                                    <td>
                                                        <a onclick="return confirmalert()" href="{{ url('/admin/app/delete-zone') }}/{{ $data->id }}"><button type="button" class="btn btn-danger waves-effect waves-light" data-effect="wave"><i class="mdi mdi-delete"></i></button></a>
                                                        </td>
                                                </tr>
                                                <?php $i++; ?>
                                            @empty
                                            <tr>
                                                <td colspan="5" class="text-center">No Record Found</td>
                                            </tr>
                                                
                                            @endforelse
                                       
                                    </tbody>
                                </table>
                            </div> <!-- end card body-->
                        </div> <!-- end card -->
                    </div><!-- end col-->
                </div>
                <!-- end row-->
            </div>
        </div>
    </div>
</div>
<!-- main content End -->
<script>
     function confirmalert()
        {
          let status = confirm("Do you really want to delete this record");
          console.log(status);
          return status;
        }
</script>
@include('admin.footer')
