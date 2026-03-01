import 'package:flutter/material.dart';
import 'package:my_engine_exam_mob/exam/data/dummy_data.dart';
import 'package:my_engine_exam_mob/exam/presentation/question_widget.dart';
import 'package:my_engine_exam_mob/shared_pref_service/shared_pref_service.dart';

class QuestionComponent extends StatefulWidget {
  const QuestionComponent({super.key});

  @override
  State<QuestionComponent> createState() => _QuestionComponentState();
}

class _QuestionComponentState extends State<QuestionComponent> {
  final PageController pageController = PageController();
  final answers = <int, int>{};

  Future<void> _selectAnswer(int questionIndex, int optionIndex) async {
    setState(() {
      answers[questionIndex] = optionIndex;
    });
    //  cach in share preferences
    await SharedPrefService().saveAnswers(answers);

    pageController.nextPage(duration: Duration(milliseconds: 300), curve: Curves.easeIn);
  }

  @override
  void initState() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      SharedPrefService().getAnswers().then((savedAnswers) {
        print('Loaded saved answers: $savedAnswers');
        setState(() {
          answers.addAll(savedAnswers);
        });
        pageController.jumpToPage(savedAnswers.length - 1);
      });
    });

    super.initState();
  }

  @override
  Widget build(BuildContext context) {
    return PageView.builder(
      controller: pageController,
      itemCount: questions.length,
      itemBuilder: (context, index) => QuestionWidget(
        questionModel: questions[index],
        selected: answers[index],
        onOptionSelected: (optionIndex) async {
          print('Selected option index: $optionIndex for question ${questions[index].question}');
          _selectAnswer(index, optionIndex);
        },
      ),
    );
  }
}
