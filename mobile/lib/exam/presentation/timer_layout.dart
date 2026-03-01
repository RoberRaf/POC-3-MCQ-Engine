import 'dart:async';

import 'package:flutter/material.dart';
import 'package:my_engine_exam_mob/api_service/api_service.dart';
import 'package:my_engine_exam_mob/api_service/time_reponse.dart';
import 'package:my_engine_exam_mob/di.dart';
import 'package:my_engine_exam_mob/exam/presentation/question_component.dart';
import 'package:my_engine_exam_mob/shared_pref_service/shared_pref_service.dart';

class TimerLayout extends StatefulWidget {
  const TimerLayout({super.key});

  @override
  State<TimerLayout> createState() => _TimerLayoutState();
}

class _TimerLayoutState extends State<TimerLayout> {
  final api = di<ApiService>();
  final _cache = SharedPrefService();
  Duration _examDuration = Duration.zero;
  Timer? _timer;
  bool _isExamEnded = false;

  Future<void> _startExam() async {
    try {
      final time = await api.postTime();
      await _cacheTimer(time);
      _startTimer(time.remainingDuration);
    } catch (e) {
      final timer = (await _cache.getCachedExamTime())!;
      _startTimer(
        timer.time?.examEndTime.difference(DateTime.now().add(timer.offset ?? Duration.zero)) ?? Duration.zero,
      );
    }
  }

  Future<void> _cacheTimer(TimeReponse time) async => await _cache.cacheExamTime(time);

  Future<Duration?> _updateTimer() async {
    try {
      final timer = await api.getTime();
      setState(() {
        _examDuration = timer.remainingDuration;
      });
      return timer.remainingDuration;
    } catch (e) {
      final timer = (await _cache.getCachedExamTime())!;
      setState(() {
        _examDuration =
            timer.time?.examEndTime.difference(DateTime.now().add(timer.offset ?? Duration.zero)) ?? Duration.zero;
      });
      return _examDuration;
    }
  }

  void _startTimer(Duration duration) async {
    setState(() {
      _examDuration = duration;
    });
    _timer = Timer.periodic(Duration(seconds: 1), (timer) {
      setState(() {
        _examDuration = _examDuration - Duration(seconds: 1);
      });
      if (_examDuration.isNegative || _examDuration == Duration.zero) {
        examEnded();
        return;
      }
      if (timer.tick % 10 == 0) {
        _updateTimer();
      }
    });
  }

  Future<void> examEnded() async {
    setState(() {
      _isExamEnded = true;
    });
    _timer?.cancel();
    // submit the answers to the backend, or add it to the sync queue to be submitted later when the app is online
  }

  Future resumeTimer() async {
    final time = await _cache.getCachedExamTime();
    if (time != null) {
      final duration = await _updateTimer();
      _startTimer(duration ?? time.time!.remainingDuration);
    }
  }

  @override
  void initState() {
    resumeTimer();
    super.initState();
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      mainAxisAlignment: MainAxisAlignment.end,
      spacing: 50,
      children: [
        Text(
          'Duration left: ${_examDuration.inHours.toString().padLeft(2, '0')}:${_examDuration.inMinutes.remainder(60).toString().padLeft(2, '0')}:${_examDuration.inSeconds.remainder(60).toString().padLeft(2, '0')}',
          style: TextStyle(fontSize: 24),
        ),
        if (_isExamEnded)
          Text('Exam ended', style: TextStyle(fontSize: 24, color: Colors.red))
        else ...[
          Expanded(child: QuestionComponent()),
          if (_timer?.isActive != true)
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                ElevatedButton(
                  onPressed: () async {
                    await _startExam();
                  },
                  child: Text('start exam'),
                ),
              ],
            ),
        ],
      ],
    );
  }
}
