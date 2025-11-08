jQuery(document).ready(function ($) {
  // Show add category form and scroll to it
  $("#add-category-btn").on("click", function () {
    $("#form-title").text("Add New Category");
    $("#category-id").val(0);
    $("#category-name").val("");
    $("#category-form-container").show();

    // Smooth scroll to the category form
    $("html, body").animate({
      scrollTop: $("#category-form-container").offset().top,
    });
  });

  // Add or update category
  $("#save-category-btn").on("click", function () {
    let categoryId = $("#category-id").val();
    let categoryName = $("#category-name").val().trim();

    if (categoryName === "") {
      alert("Category name is required");
      return;
    }

    $.ajax({
      url: apigenie_ajax.ajax_url,
      type: "POST",
      data: {
        action: "add_or_update_category",
        category_id: categoryId,
        category_name: categoryName,
      },
      success: function (response) {
        if (response.success) {
          if (response.data.action === "added") {
            let newRow = `
                            <tr id="category-${response.data.id}">
                                <td><span class="category-name">${response.data.name}</span></td>
                                <td>
                                    <button class="edit-category-btn button-secondary" data-id="${response.data.id}">Edit</button>
                                    <button class="delete-category-btn button-secondary" data-id="${response.data.id}">Delete</button>
                                </td>
                            </tr>`;
            $("#category-list").append(newRow);
          } else if (response.data.action === "updated") {
            $(`#category-${response.data.id} .category-name`).text(
              response.data.name
            );
          }
          $("#category-form-container").hide();
        } else {
          alert(response.data);
        }
      },
    });
  });

  // Edit category
  $(document).on("click", ".edit-category-btn", function () {
    let categoryId = $(this).data("id");
    let categoryName = $(this).closest("tr").find(".category-name").text();

    $("#form-title").text("Edit Category");
    $("#category-id").val(categoryId);
    $("#category-name").val(categoryName);
    $("#category-form-container").show();

    // Smooth scroll to the category form
    $("html, body").animate(
      {
        scrollTop: $("#category-form-container").offset().top,
      },
      500
    );
  });

  // Delete category
  $(document).on("click", ".delete-category-btn", function () {
    if (!confirm("Are you sure you want to delete this category?")) {
      return;
    }

    let categoryId = $(this).data("id");

    $.ajax({
      url: apigenie_ajax.ajax_url,
      type: "POST",
      data: {
        action: "delete_category",
        category_id: categoryId,
      },
      success: function (response) {
        if (response.success) {
          $(`#category-${categoryId}`).remove();
        } else {
          alert("Error deleting category");
        }
      },
    });
  });

  // Cancel button action
  $("#cancel-category-btn").on("click", function () {
    $("#category-form-container").hide();
  });
});
