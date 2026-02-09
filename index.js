
const foodMap = {
  "ugali": "menu.html#ugali",
  "pilau": "menu.html#pilau",
  "chipsi": "menu.html#chipsi",
  "biryani": "menu.html#biryani",
  "pizza": "menu.html#pizza",
  "burger": "menu.html#burger",
  "salad": "menu.html#salad"
};

function searchFood() {
  const query = document.getElementById("searchBox").value.toLowerCase().trim();
  const resultBox = document.getElementById("searchResult");
  resultBox.innerHTML = "";

  // ✅ Require registration first
  const isRegistered = localStorage.getItem("registeredUser");
  if (!isRegistered) {
    alert("You must register first before searching for food.");
    window.location.href = "register.html";
    return;
  }

  // ✅ Require login after registration
  const isLoggedIn = localStorage.getItem("loggedInUser");
  if (!isLoggedIn) {
    alert("You must log in before searching for food.");
    window.location.href = "login.html";
    return;
  }

  // ✅ Search food
  let found = false;
  for (let key in foodMap) {
    if (query.includes(key)) {
      window.location.href = foodMap[key];
      found = true;
      break;
    }
  }

  if (!found) {
    resultBox.style.color = "red";
    resultBox.textContent = "Food not found. Please check the menu.";
  }
}

// Attach events
document.addEventListener("DOMContentLoaded", () => {
  document.getElementById("searchBtn").addEventListener("click", searchFood);

  document.getElementById("searchBox").addEventListener("keypress", (e) => {
    if (e.key === "Enter") {
      searchFood();
    }
  });
});