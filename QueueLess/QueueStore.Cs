using System;
using System.Collections.Generic;
using System.Linq;

namespace QueueLess.Models
{
    public record PlaceItem(string Id, string Name, string ImageFile, string DepartmentsCsv, int AvgMinutes);

    public class TicketItem
    {
        public string Number { get; set; } = "";
        public string PlaceName { get; set; } = "";
        public string Department { get; set; } = "";
        public string ClientName { get; set; } = "";
        public bool IsUrgent { get; set; }
        public string Status { get; set; } = "Waiting";
        public DateTime CreatedAt { get; set; } = DateTime.Now;
    }

    public static class QueueStore
    {
        public static List<PlaceItem> Places { get; } = new()
        {
            new("hospital", "مستشفى", "hospital.png", "طوارئ,باطنة,أسنان", 8),
            new("clinic", "عيادة", "clinic.png", "كشف عام,تحاليل,متابعة", 10),
            new("bank", "بنك", "bank.png", "خدمة عملاء,خزينة,قروض", 6),
            new("gov", "مصلحة حكومية", "gov.png", "استعلامات,أوراق رسمية,سداد", 12)
        };

        public static List<TicketItem> Tickets { get; } = new();
        public static List<string> Logs { get; } = new();
        private static int _counter = 1;

        public static TicketItem AddTicket(string placeName, string dept, string name, bool isUrgent)
        {
            var ticket = new TicketItem
            {
                Number = $"{(isUrgent ? "E" : "Q")}-{_counter++:000}",
                PlaceName = placeName,
                Department = string.IsNullOrWhiteSpace(dept) ? "عام" : dept,
                ClientName = string.IsNullOrWhiteSpace(name) ? "مراجع" : name,
                IsUrgent = isUrgent
            };
            Tickets.Add(ticket);
            Logs.Insert(0, $"{DateTime.Now:HH:mm} - حجز {ticket.Number} ({placeName} - {ticket.Department})");
            return ticket;
        }

        public static TicketItem? CallNext(string? placeName = null)
        {
            foreach (var t in Tickets.Where(x => x.Status == "Serving"))
                t.Status = "Done";

            var q = Tickets.Where(x => x.Status == "Waiting");
            if (!string.IsNullOrWhiteSpace(placeName))
                q = q.Where(x => x.PlaceName == placeName);

            var next = q.OrderByDescending(x => x.IsUrgent).ThenBy(x => x.CreatedAt).FirstOrDefault();
            if (next != null)
            {
                next.Status = "Serving";
                Logs.Insert(0, $"{DateTime.Now:HH:mm} - استدعاء {next.Number} ({next.PlaceName})");
            }
            return next;
        }

        public static int AheadCount(TicketItem ticket) =>
            Tickets.Count(x => x.Status == "Waiting" && x.PlaceName == ticket.PlaceName &&
                             ((ticket.IsUrgent && x.IsUrgent && x.CreatedAt < ticket.CreatedAt) ||
                              (!ticket.IsUrgent && (x.IsUrgent || x.CreatedAt < ticket.CreatedAt))));

        public static int EstimatedMinutes(TicketItem ticket) =>
            AheadCount(ticket) * (Places.FirstOrDefault(p => p.Name == ticket.PlaceName)?.AvgMinutes ?? 7);
        public static List<string> GetDepartmentsForPlace(string? placeName)
        {
            var place = Places.FirstOrDefault(p => p.Name == placeName) ?? Places.FirstOrDefault();
            if (place == null || string.IsNullOrWhiteSpace(place.DepartmentsCsv))
                return new List<string>();

            return place.DepartmentsCsv
                .Split(',', StringSplitOptions.RemoveEmptyEntries | StringSplitOptions.TrimEntries)
                .Distinct()
                .ToList();
        }
    }
}