<?php
if(!defined('ABSPATH'))exit;
class CRMA_Elementor_Widget extends \Elementor\Widget_Base{
 private $crma_mode;
 public function __construct($data=[],$args=null,$mode='consultation'){$this->crma_mode=crma_mode($mode);parent::__construct($data,$args);}
 public function get_name(){return 'crm-agent-'.$this->crma_mode;}
 public function get_title(){return 'CRM Agent — '.(['consultation'=>'Consultation','floating'=>'Floating Chat','launcher'=>'Chat Launcher','tracking'=>'Project Tracker','lead'=>'Lead Enquiry'][$this->crma_mode]);}
 public function get_icon(){return 'eicon-comments';}
 public function get_categories(){return ['crm-agent'];}
 protected function register_controls(){$this->start_controls_section('crma_layout',['label'=>'Placement']);$this->add_control('position',['label'=>'Floating position','type'=>\Elementor\Controls_Manager::SELECT,'default'=>'right','options'=>['right'=>'Right','left'=>'Left']]);$this->end_controls_section();
 $this->start_controls_section('crma_appearance',['label'=>'Chat appearance','tab'=>\Elementor\Controls_Manager::TAB_STYLE]);
 foreach(crma116_appearance_labels() as $key=>$label){
  $choices=crma116_choices($key);$control=['label'=>$label,'default'=>'','description'=>'Blank inherits CRM Agent deployment settings.'];
  if($choices!==null){$control['type']=\Elementor\Controls_Manager::SELECT;$control['options']=$choices;}
  elseif(substr($key,-6)==='_color'){$control['type']=\Elementor\Controls_Manager::COLOR;$control['global']=['active'=>false];}
  else{$control['type']=\Elementor\Controls_Manager::TEXT;}
  $this->add_control($key,$control);
 }
 $this->end_controls_section();}
 protected function render(){$settings=$this->get_settings_for_display();echo crma_render(array_merge(crma116_appearance($settings),['mode'=>$this->crma_mode,'position'=>$settings['position']??'right']));}
}
