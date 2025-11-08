jQuery(document).ready(function ($) {
  function fetchConnectors(page) {
    var searchName = $("#search_name").val();
    var filterCategory = $("#filter_category").val();

    $.ajax({
      url: ajaxurl,
      type: "GET",
      dataType: "json",
      data: {
        action: "fetch_connectors",
        search_name: searchName,
        filter_category: filterCategory,
        paged: page,
      },
      success: function (response) {
        $("#connector-list").html(response.connectors_html);
        $("#connectors_pagination").html(response.connectors_pagination_html);
      },
    });
  }

  // Fetch initial connectors list on page load
  fetchConnectors(1);

  // Handle filter form submission
  $("#connector-filter-form").on("submit", function (e) {
    e.preventDefault();
    fetchConnectors(1);
  });

  // Handle pagination clicks
  $(document).on("click", ".pagination-links a", function (e) {
    e.preventDefault();
    var page = $(this).data("page");
    fetchConnectors(page);
  });

  // Handle connector deletion
  $(document).on("click", ".delete-connector", function (e) {
    e.preventDefault();

    var connectorId = $(this).data("id");

    if (confirm("Are you sure you want to delete this connector?")) {
      $.ajax({
        url: ajaxurl,
        type: "POST",
        data: {
          action: "delete_connector",
          id: connectorId,
        },
        success: function () {
          fetchConnectors(1); // Re-fetch connectors after deletion
        },
      });
    }
  });
});
