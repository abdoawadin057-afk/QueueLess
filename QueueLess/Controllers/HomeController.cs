using System.Linq;
using Microsoft.AspNetCore.Mvc;
using QueueLess.Models;

namespace QueueLess.Controllers
{
    public class HomeController : Controller
    {
        public IActionResult Index() => RedirectToAction(nameof(Places));

        public IActionResult Places() => View(QueueStore.Places);

        public IActionResult Booking(string? place)
        {
            ViewBag.SelectedPlace = place ?? QueueStore.Places.First().Name;
            ViewBag.Places = QueueStore.Places;
            return View();
        }

        [HttpPost]
        public IActionResult Booking(string placeName, string department, string clientName, bool isUrgent)
        {
            var ticket = QueueStore.AddTicket(placeName, department, clientName, isUrgent);
            return RedirectToAction(nameof(Tracker), new { number = ticket.Number });
        }

        public IActionResult Tracker(string? number)
        {
            var ticket = QueueStore.Tickets.FirstOrDefault(t => t.Number == number)
                         ?? QueueStore.Tickets.LastOrDefault();
            ViewBag.Ahead = ticket == null ? 0 : QueueStore.AheadCount(ticket);
            ViewBag.Eta = ticket == null ? 0 : QueueStore.EstimatedMinutes(ticket);
            return View(ticket);
        }

        public IActionResult Dashboard()
        {
            ViewBag.Waiting = QueueStore.Tickets.Count(t => t.Status == "Waiting");
            ViewBag.Urgent = QueueStore.Tickets.Count(t => t.Status == "Waiting" && t.IsUrgent);
            ViewBag.Serving = QueueStore.Tickets.FirstOrDefault(t => t.Status == "Serving")?.Number ?? "---";
            ViewBag.Done = QueueStore.Tickets.Count(t => t.Status == "Done");
            ViewBag.Logs = QueueStore.Logs.Take(6).ToList();
            return View();
        }

        public IActionResult QueueControl(string? place)
        {
            ViewBag.SelectedPlace = place ?? "";
            ViewBag.Places = QueueStore.Places;
            var list = QueueStore.Tickets.Where(t => t.Status == "Waiting");
            if (!string.IsNullOrWhiteSpace(place)) list = list.Where(t => t.PlaceName == place);
            ViewBag.Queue = list.OrderByDescending(t => t.IsUrgent).ThenBy(t => t.CreatedAt).ToList();
            ViewBag.Current = QueueStore.Tickets.FirstOrDefault(t => t.Status == "Serving");
            return View();
        }

        [HttpPost]
        public IActionResult CallNext(string? place)
        {
            QueueStore.CallNext(place);
            return RedirectToAction(nameof(QueueControl), new { place });
        }

        public IActionResult Reports() => View(QueueStore.Tickets.ToList());
    }
}