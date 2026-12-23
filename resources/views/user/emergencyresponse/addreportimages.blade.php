@extends('layouts.multiselect')
@section('record-workflow-module', 'emergency')
@section('record-workflow-title', 'Upload drill evidence')

@section('content')

     
<style> 
 .stepsactive{
    font-size:13px;
    color:#25499c;
    /* background-color: #d9e2f6; */
    background-color: #17a2b8;   
    border-color: #d9e2f6;
    padding:5px 5px 5px 5px;
    border-radius:5px;
} 
.stepsnonactive{
    font-size:13px;
    color:#343a40;
    /* background-color: #edf0f2; */
    /* background-color: #FAEBD7; */
    /* border-color: #edf0f2; */
    background-color: #708090;
    border-color: #FFFFE0;
    padding:5px 5px 5px 5px;
    border-radius:5px;
} 
 .next-arrow {
        font-size: 30px;
        padding-top: 55px; 
        padding-left:20px;
        padding-right:20px;
        /* color: #007bff; */
        color: #17a2b8;
        transform: rotate(0deg);
  }
  .next-arrow2 {
        font-size: 30px;
        padding-top: 55px; 
        padding-left:20px; 
        padding-right:20px;
        color:darkgrey;
        transform: rotate(0deg);
  }
  input,select,textarea,span.select2.select2-container.select2-container--default{
        /* outline: 1px solid #AFEEEE; */
        outline: 1px solid #B0E0E6;
    }
    hr {
    display: block;
    height: 1px;
    border: 0;
    border-top: 1px solid #B0E0E6;
    border-style: dashed;
    margin: 1em 0;
    padding: 0;
}
</style>

    <!-- START Hero -->
    <!-- END Hero -->

    <!-- Page Content -->
    <div class="content">
     <div class="block block-rounded ">
        <div class="block-content block-content-full">

        <table width="100%">
             <!-- Step blocks starts -->
            <tr><td style="padding-top:20px;">
               <table align="center">
                    <tr>
                        <td width="25%" class="text-center stepsactive text-white">
                            <b>Step 1<br>Create Report</b>
                        </td>
                        <td><span class="next-arrow">&rarr;</span></td>
                        <td width="25%"class="text-center text-muted stepsnonactive text-white">
                            <b>Step 2<br>Review</b>
                        </td>
                        <td ><span class="next-arrow2">&rarr;</span></td>
                        <td width="25%" class="text-center text-muted stepsnonactive text-white">
                            <b>Step 3<br>Approval</b>
                        </td>
                                                            
                    </tr>
                </table>
           </td></tr>
           </table>
            <!-- End Step blocks -->
    
        <div class="risk-module-form px-3 py-3">
            <h2 class="h5" id="drill-evidence-label">Upload images</h2>
            <form method="post" action="{{ route('emergency.image.store') }}" enctype="multipart/form-data"
                  class="record-workflow-form dropzone" id="dropzone" aria-labelledby="drill-evidence-label" aria-describedby="drill-evidence-help">
                @csrf
            </form>
            <p class="form-text text-muted mb-3" id="drill-evidence-help">
                Upload up to 6 JPEG, PNG, or GIF images at a time. Each image must be smaller than 160 KB.
            </p>
            <div class="record-intake-actions">
                <a href="{{ route('emergency.register', ['msg' => '1']) }}" class="btn btn-primary">Submit</a>
            </div>
        </div>

    
        </div>
      </div>
    </div>
   <!-- End Page Content -->             
    @include('user.emergencyresponse.header_options') 

    <script src="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.4.0/min/dropzone.min.js"></script>

    <script type="text/javascript">
        let CSRF_TOKEN = "";
    window.onload = function() {
        CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
    }

        Dropzone.options.dropzone ={
            maxFiles: 6, 
            // maxFilesize:12,
            maxFilesize:0.16,
            renameFile: function(file) {
                var dt = new Date();
                var time = dt.getTime();
               return time+file.name;
            },
            acceptedFiles: ".jpeg,.jpg,.png,.gif",
            addRemoveLinks: true,
            timeout: 50000,
            removedfile: function(file) 
            {
                var name = file.upload.filename;
                console.log(name);
                $.ajax({
                    type: 'POST',
                    url: '{{ url("user/emergencyresponse/image/delete") }}',
                    data: {filename: name, _token: CSRF_TOKEN},
                    success: function (data){
                        console.log("File has been successfully removed!!");
                    },
                    error: function(xhr, status, error) {
                            console.error(xhr.responseText);
                        }});
                    var fileRef;
                    return (fileRef = file.previewElement) != null ? 
                    fileRef.parentNode.removeChild(file.previewElement) : void 0;
            },
};
</script>
     
    
@endsection