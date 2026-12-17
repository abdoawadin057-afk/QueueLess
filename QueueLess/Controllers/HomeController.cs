using System;
using System.Linq;
using Microsoft.AspNetCore.Http;
using Microsoft.AspNetCore.Mvc;
using QueueLess.Models;

namespace QueueLess.Controllers
{
    public class HomeController : Controller
    {
        private bool IsLoggedIn() => !string.IsNullOrEmpty(HttpContext.Session.GetString("UserRole"));
        private bool IsAdmin() => HttpContext.Session.GetString("UserRole") == "Admin";

        public IActionResult Index()
        {
            if (!IsLoggedIn()) return RedirectToAction(nameof(Login));
            return IsAdmin() ? RedirectToAction(nameof(Dashboard)) : RedirectToAction(nameof(Places));
        }

        [HttpGet]
        public IActionResult Login()
        {
            return View();
        }

        [HttpPost]
        public IActionResult Login(string role, string? username, string? password)
        {
            if (string.IsNullOrWhiteSpace(username) || string.IsNullOrWhiteSpace(password))
            {
                ViewBag.Error = "من فضلك أدخل اسم المستخدم وكلمة المرور.";
                return View();
            }

            if (role == "Admin")
            {
                if (username == "Awadin" && password == "1234")
                {
                    HttpContext.Session.SetString("UserRole", "Admin");
                    HttpContext.Session.SetString("Username", username);
                    return RedirectToAction(nameof(Dashboard));
                }

                ViewBag.Error = "بيانات الأدمن غير صحيحة (Awadin / 1234).";
                return View();
            }

            HttpContext.Session.SetString("UserRole", "User");
            HttpContext.Session.SetString("Username", username);
            return RedirectToAction(nameof(Places));
        }

        public IActionResult Logout()
        {
            HttpContext.Session.Clear();
            return RedirectToAction(nameof(Login));
        }

        public IActionResult Places()
        {
            if (!IsLoggedIn()) return RedirectToAction(nameof(Login));
            return View(QueueStore.Places);
        }

        [HttpGet]
        public IActionResult Booking(string? place)
        {
            if (!IsLoggedIn()) return RedirectToAction(nameof(Login));

            var selectedPlace = !string.IsNullOrWhiteSpace(place) && QueueStore.Places.Any(p => p.Name == place)
                ? place
                : QueueStore.Places.First().Name;

            ViewBag.Places = QueueStore.Places.Select(p => p.Name).ToList();
            ViewBag.SelectedPlace = selectedPlace;
            ViewBag.Departments = QueueStore.GetDepartmentsForPlace(selectedPlace);

            return View();
        }

        [HttpPost]
        public IActionResult Booking(string placeName, string department, string clientName, bool isUrgent)
        {
            if (!IsLoggedIn()) return RedirectToAction(nameof(Login));

            var ticket = QueueStore.AddTicket(placeName, department, clientName, isUrgent);
            return RedirectToAction(nameof(Tracker), new { number = ticket.Number });
        }

        public IActionResult Tracker(string? number)
        {
            if (!IsLoggedIn()) return RedirectToAction(nameof(Login));

            var ticket = QueueStore.Tickets.FirstOrDefault(t => t.Number == number)
                         ?? QueueStore.Tickets.LastOrDefault();

            ViewBag.Ahead = ticket == null ? 0 : QueueStore.AheadCount(ticket);
            ViewBag.Eta = ticket == null ? 0 : QueueStore.EstimatedMinutes(ticket);
            return View(ticket);
        }

        public IActionResult Dashboard()
        {
            if (!IsAdmin()) return RedirectToAction(nameof(Login));

            ViewBag.Waiting = QueueStore.Tickets.Count(t => t.Status == "Waiting");
            ViewBag.Urgent = QueueStore.Tickets.Count(t => t.Status == "Waiting" && t.IsUrgent);
            ViewBag.Serving = QueueStore.Tickets.FirstOrDefault(t => t.Status == "Serving")?.Number ?? "---";
            return View(QueueStore.Tickets);
        }

        public IActionResult QueueControl()
        {
            if (!IsAdmin()) return RedirectToAction(nameof(Login));
            return View(QueueStore.Tickets);
        }

        [HttpPost]
        public IActionResult CallNext(string? placeName)
        {
            if (!IsAdmin()) return RedirectToAction(nameof(Login));

            QueueStore.CallNext(placeName);
            return RedirectToAction(nameof(QueueControl));
        }

        public IActionResult Reports()
        {
            if (!IsAdmin()) return RedirectToAction(nameof(Login));

            ViewBag.Total = QueueStore.Tickets.Count;
            ViewBag.Urgent = QueueStore.Tickets.Count(t => t.IsUrgent);
            ViewBag.Waiting = QueueStore.Tickets.Count(t => t.Status == "Waiting");
            ViewBag.Serving = QueueStore.Tickets.Count(t => t.Status == "Serving");
            ViewBag.Logs = QueueStore.Logs;
            return View(QueueStore.Tickets);
        }
    }
}