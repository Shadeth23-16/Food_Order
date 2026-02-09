const loginForm = document.getElementById("loginForm");
const loginMsg = document.getElementById("loginMsg");

loginForm.addEventListener("submit", (e) => {
  e.preventDefault();

  const formData = new FormData(loginForm);

  fetch("../backend/api/login.php", {
    method: "POST",
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.status === "success") {
      loginMsg.innerHTML = `Login successful!<br>Name: ${data.user.name}<br>Email: ${data.user.email}`;
      loginMsg.style.color = "green";
      setTimeout(() => window.location.href = "index.html", 2000);
    } else {
      loginMsg.textContent = data.message;
      loginMsg.style.color = "red";
    }
  })
  .catch(error => {
    console.error("Login error:", error);
    loginMsg.textContent = "Server error. Please try again.";
    loginMsg.style.color = "red";
  });
});