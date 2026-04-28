define(['jquery', 'core/ajax', 'core/templates', 'core/str'], function($, ajax, templates, str) {
    return {
        init: function() {
            const loadTemplates = () => {
                $('#loading-icon').show();
                $('#course-templates').hide();

                $('#imagePreview').attr('src', '/local/course_templates/course_image.png');

                ajax.call([{
                    methodname: 'local_course_templates_get_template_list',
                    args: {}
                }])[0].done(function(response) {
                    // Render the templates.
                    templates.render('local_course_templates/choose_template', { templates: response.templates })
                        .done(function(course_templates) {
                            $('#course-templates').html(course_templates).show();
                            $('#loading-icon').hide();
                        });

                }).fail(function(error) {
                    console.error('Error rendering template:', error);
                    $('#loading-icon').hide();
                    $('#course-templates').show();
                });
            };

            // Initial load.
            loadTemplates();

            // Event listener for pagination links.
            $(document).on('click', 'button.useastemplate', function(e) {
                e.preventDefault();
                $('#loading-icon').show();
                $('#course-templates').html('');

                const cid = $(this).data('cid'); // Ensure 'data-id' is present in the HTML element.
                if (!cid) {
                    console.error('Template ID is missing.');
                    return;
                }

                const options = {
                    ids: [cid] // Pass the course ID as an array
                };

                ajax.call([{ 
                    methodname: 'core_course_get_courses', args: { options } 
                }])[0].done(function(data) {
                    $('#loading-icon').hide();
                    var course = data[0];
                    // Reset the form fields 
                    //$('form.form')[0].reset();
                    
                    //alert(course.summary);
                        $('#id_cid').val(cid);
                        $('#id_name').val(course.fullname);
                        $('#id_shortname').val(course.shortname);
                        $('#id_categoryid').val(course.categoryid);
                        $('#id_course_description').val(course.summary);
                        
                        //$('#id_visible').val(course.visible);
                        //$('#id_startdate').val(course.startdate);
                        //$('#id_enddate').val(course.enddate);

                        // Clear the editor and set new value 
                        tinymce.get('id_course_description').setContent(''); // Clear the editor content 
                        tinymce.get('id_course_description').setContent(course.summary);

                    stepper.next();
                }).fail(function(ex) { 
                    console.error(ex.message); 
                    $('#loading-icon').hide();
                });
            });

            $(document).on('click', 'button#backtotemplate', function(e) {
                e.preventDefault();
                stepper.previous();
                loadTemplates();
            });

            $(document).on('click', 'button#nexttoselectimage', function(e) {
                e.preventDefault();
                var fullname = $('#id_name').val().trim();
                var shortname = $('#id_shortname').val().trim();
                var categoryid = $('#id_categoryid').val().trim();

                $('#id_error_coursefullname').hide();
                $('#id_error_shortname').hide();
                $('#id_error_categoryid').hide();

                // Check if the name field is empty
                if (!fullname) {
                    $('#id_error_coursefullname').text(str.get_string('missingfullname')).show();
                    $('#id_name').focus();
                    return;
                }
                if (!shortname) {
                    $('#id_error_shortname').text(str.get_string('missingshortname')).show();
                    $('#id_shortname').focus();
                    return;
                }
                if (!categoryid) {
                    $('#id_error_categoryid').text(str.get_string('missingcategory')).show();
                    $('html, body').animate({ 
                        scrollTop: $('#id_shortname').offset().top 
                    }, 200);
                    return;
                }
                
                $('#loading-icon').show();

                ajax.call([{
                    methodname: 'local_course_templates_check_shortname',
                    args: { shortname: shortname }
                }])[0].done(function(response) {
                    $('#loading-icon').hide();
                    if (response.message.length > 0) {
                        $('#id_error_shortname').text(response.message).show();
                        $('#id_shortname').focus();
                        return;
                    } else {
                        stepper.next();
                    }
                }).fail(function(ex) {
                    console.error(ex.message);
                });
            });

            $(document).on('click', 'button#savetocourse', function(e) {
                e.preventDefault();

                $('#savetocourse').parent().children().hide();
                $('#savetocourse').after('<div id="local-course-templates-throbber"></div>');
                
                var fullname = $('#id_name').val().trim();
                var shortname = $('#id_shortname').val().trim();
                var categoryid = $('#id_categoryid').val().trim();
                var cid = $('#id_cid').val().trim();

                ajax.call([{
                    methodname: 'local_course_templates_save_course',
                    args: { 
                        fullname: fullname,
                        shortname: shortname,
                        categoryid: categoryid,
                        cid: cid,
                    },
                }])[0].done(function(response) {
                    if (response.status === 1) {
                        //$('#local-course-templates-throbber').hide();
                        //$('#local-course-templates-throbber').remove();
                        //$('#savetocourse').parent().children().show();
                        if ($('#jump_to').val() == 1) {
                            window.location.href = $('#success_returnurl').val()
                                + "/course/view.php?id=" + response.courseid;
                        } else {
                            window.location.href = $('#success_returnurl').val()
                                + "/course/edit.php?id=" + response.courseid;
                        }
                    } else if(response.status === 0) {
                        $('#local-course-templates-throbber').remove();
                    }
                    
                    
                }).fail(function(ex) {
                    console.error(ex.message);
                    $('#savetocourse').parent().children().show();
                });

            });
        }
    };
});
