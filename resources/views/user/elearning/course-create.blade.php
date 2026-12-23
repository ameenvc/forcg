<div class="modal fade course-create" id="new_course" tabindex="-1" aria-labelledby="course-create-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <form class="modal-content" method="post" action="{{ route('elearning.add_course') }}" enctype="multipart/form-data" data-course-create>
            @csrf
            <header class="modal-header course-create-header">
                <div>
                    <h2 id="course-create-title">Create a course</h2>
                    <p>Save a draft, then add lessons and publish it when it’s ready.</p>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </header>
            <div class="modal-body course-create-body">
                <div class="course-create-fields">
                    <ul class="alert alert-danger" data-course-errors role="alert" tabindex="-1" hidden></ul>
                    <div class="course-create-field">
                        <label for="course_name">Course title <span aria-hidden="true">*</span></label>
                        <input class="form-control" id="course_name" name="name" maxlength="255" placeholder="e.g. ISO 9001 Awareness" required>
                    </div>
                    <div class="course-create-field">
                        <label for="course-labels">Labels <span>Optional</span></label>
                        <input class="form-control" id="course-labels" name="labels" placeholder="ISO 9001, Quality" aria-describedby="course-labels-help">
                        <small id="course-labels-help">Separate labels with commas.</small>
                    </div>
                    <div class="course-create-field">
                        <label for="course-departments">Departments <span>Optional</span></label>
                        <select class="form-control" name="departments[]" id="course-departments" multiple aria-describedby="course-departments-help">
                            @foreach($departments as $department)
                                <option value="{{ $department->id }}">{{ $department->departmentname }}</option>
                            @endforeach
                        </select>
                        <small id="course-departments-help">Associate the course with teams. Assign learners separately after publishing.</small>
                    </div>
                    <div class="course-create-field">
                        <label for="course-cover">Cover image <span>Optional</span></label>
                        <input class="form-control-file" type="file" id="course-cover" name="cover" accept="image/png,image/jpeg" aria-describedby="course-cover-help">
                        <small id="course-cover-help">JPEG or PNG, up to 5 MB.</small>
                        <button class="course-cover-remove" type="button" data-course-remove-cover hidden>Remove cover</button>
                    </div>
                </div>
                <aside class="course-create-preview" aria-label="Catalog preview">
                    <h3>Catalog preview</h3>
                    <div class="course-preview-card">
                        <div class="course-preview-cover">
                            <i class="fas fa-book-open" aria-hidden="true"></i>
                            <img data-course-cover-preview alt="" hidden>
                        </div>
                        <div class="course-preview-details">
                            <strong data-course-title-preview>Untitled course</strong>
                            <span>Draft · Self-paced</span>
                            <ul data-course-labels-preview hidden></ul>
                        </div>
                    </div>
                </aside>
            </div>
            <footer class="modal-footer course-create-footer">
                <button class="learning-button" type="button" data-dismiss="modal">Cancel</button>
                <button class="learning-button" type="submit" name="destination" value="catalog">Save draft</button>
                <button class="learning-button learning-primary" type="submit" name="destination" value="lessons">Save and add lessons <span aria-hidden="true">→</span></button>
                <span class="sr-only" data-course-save-status role="status"></span>
            </footer>
        </form>
    </div>
</div>
