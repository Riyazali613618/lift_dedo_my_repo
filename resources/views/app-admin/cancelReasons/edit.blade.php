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
                    <h3 class="mb-1 font-weight-bold">Update Cancellation Reason</h3>
                    <ol class="breadcrumb mb-0 mt-1">
                        <li class="breadcrumb-item">
                            <a href="{{ url('/home') }}">
                                <i class="bx bx-home fs-xs"></i>
                            </a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="{{ route('cancellation.index') }}">
                                Cancellation Reason List
                            </a>
                        </li>
                    </ol>
                </div>
                <a href="{{ route('cancellation.index') }}">
                    <h3 class="mb-1 font-weight-bold"><u>Back</u></h3>
                </a>
            </div>
        </div>

        <!-- page content -->
        <div class="page-content-wrapper mt--45">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-lg-10">
                        <div class="card">
                            <div class="card-header">
                                
                            </div>
                            <div class="card-body">
                                @if (session()->has('error'))
                                    <div class="alert alert-danger">
                                        <button type="button" class="close" data-dismiss="alert">×</button>
                                        {{ session()->get('error') }}
                                    </div>
                                @elseif (session()->has('success'))
                                    <div class="alert alert-success">
                                        <button type="button" class="close" data-dismiss="alert">×</button>
                                        {{ session()->get('success') }}
                                    </div>
                                @endif
                                <form id="cancelID" class="needs-validation" method="POST" action="{{ route('cancellation.update', $cancelReason->id) }}" novalidate>
                                    @csrf
                                    <div class="form-group">
                                        <label for="validation-fname">Cancellation Reason</label>
                                        <textarea name="reason" class="form-control" rows="5">{{ $cancelReason->reason }}</textarea>
                                        @error('reason')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                    <div class="form-group">
                                        <label for="validation-fname">User Type</label>
                                        <select name="user_type" class="form-control">
                                            <option value="">Select User Type</option>
                                            <option value="1" {{ $cancelReason->user_type == 1 ? 'selected' : '' }}>Customer</option>
                                            <option value="2" {{ $cancelReason->user_type == 2 ? 'selected' : '' }}>Toto Driver</option>
                                        </select>
                                        @error('user_type')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                    <button class="btn btn-primary" type="submit">Submit</button>
                                </form>
                            </div> <!-- end card-body-->
                        </div> <!-- end card-->
                    </div> <!-- end col-->
                </div>
            </div>
        </div>

    </div>

</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.3/jquery.validate.min.js"></script>
<script>
    jQuery('#cancelID').validate({
        rules: {
            reason: {
                required: true,
            },
            user_type: {
                required: true,
            },
        },
        messages: {
            reason: {
                required: "Please Enter Cancellation Reason",
            },
            user_type: {
                required: "Please Select User Type",
            },
        },
        submitHandler: function(form) {
            form.submit();
        }
    });
</script>
<!-- main content End -->
@include('admin.footer')