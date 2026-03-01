class TimeReponse {
  final DateTime serverTime;
  final DateTime examStartTime;
  final DateTime examEndTime;
  final Duration remainingDuration;

  TimeReponse({
    required this.serverTime,
    required this.examStartTime,
    required this.examEndTime,
    required this.remainingDuration,
  });

  TimeReponse.fromJson(Map<String, dynamic> json)
    : serverTime = DateTime.parse(json['server_time']),
      examStartTime = DateTime.parse(json['exam_start_time']),
      examEndTime = DateTime.parse(json['exam_end_time']),
      remainingDuration = Duration(seconds: json['remaining_duration']);
}
