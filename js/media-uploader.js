jQuery(document).ready(function ($) {
  var file_frame;

  $("#upload_image_button").on("click", function (e) {
    e.preventDefault();

    // If the media frame already exists, reopen it.
    if (file_frame) {
      file_frame.open();
      return;
    }

    // Create the media frame.
    file_frame = wp.media({
      title: "Select or Upload Image",
      button: {
        text: "Use this image",
      },
      multiple: false,
    });

    // When an image is selected, run a callback.
    file_frame.on("select", function () {
      // Get the selected image attachment.
      var attachment = file_frame.state().get("selection").first().toJSON();

      // Update the image preview and URL fields.
      $("#image_preview").attr("src", attachment.url).show();
      $("#image_url").val(attachment.url);
    });

    // Open the media frame.
    file_frame.open();
  });
});
