function loadScript(url) {
    var script = document.createElement("script"); // create a script DOM node
    script.src = url; // set its src to the provided URL

    document.head.appendChild(script); // add it to the end of the head section of the page (could change 'head' to 'body' to add it to the end of the body section instead)
}

loadScript("https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.1/jquery.min.js");

$(".submit_button").click(function (e) {
  
    e.preventDefault();
    document.getElementById("form_loading_state").style.display = "block";
    document.getElementById("submit_button").style.display = "none";
    var list_id = document.getElementById("list").value;
    var email = document.getElementById("email").value;

    $.post(
        "https://mail.tribearc.com/subscribe",
        {
            list: list_id,
            email: email,
            subform: "yes",
            boolean: "true",
        },
        function (data, status) {
            console.log("data", data, "status", status);
            document.getElementById("success-res").innerText = data;
            document.getElementById("form_loading_state").style.display = "none";
            document.getElementById("submit_button").style.display = "block";
            document.getElementById("email").value = "";
        }
    );
});

$("form").on("submit", function (e) {
    e.preventDefault();
});

// document.getElementById("button3").addEventListener("click", () => {
//     document.getElementById("btn-3").style.display = "block";
//     document.getElementById("button3").style.display = "none";

//     var list_id = document.getElementById("sample4list").value;
//     var payload = {
//         list: list_id,
//     }
//     fetch("https://mail.tribearc.com/subscribe", {
//         method: 'post',
//         body: JSON.stringify(payload),
//         headers: {
//             'Accept': 'application/json',
//             'Content-Type': 'application/json'
//         }
//     }).then((response) => {
//         return response.json()
//     }).then((res) => {
//         console.log("res...", res)

//         // document.getElementById("btn-3").style.display = "none";
//         // document.getElementById("button3").style.display = "block";
//         // document.getElementById("email3").value = "";
//     }).catch((error) => {
//         console.log("error...", error)
//     })
// });
